<?php

namespace App\Services\Payment;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifications\WhatsAppOrderNotificationService;
use App\Services\Shopify\ShopifyInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MyfatoorahService
{
    private $token;

    private $url;

    public function __construct()
    {
        $this->token = config('payment.mayfatoorah.token');
        $this->url = config('payment.mayfatoorah.url');
    }

    public function getPaymentUrl($order)
    {
        try {
            $phone = (string) $order->user?->phone;
            $user = User::find($order->user_id);

            // $formattedPhone = preg_replace('/^00/', '', $phone);
            // if (strlen($formattedPhone) !== 11) {
            //     throw new \Exception("CustomerMobile must be 11 digits long after removing 00.");
            // }

            // KNET = 1 /  VISA = 2 / Apple Pay = 24 / Google Pay = 26
            $pt = mb_strtolower((string) $order->payment_type, 'UTF-8');

            if (str_contains($pt, 'knet')) {
                $paymentMethodId = 1;
            } elseif (str_contains($pt, 'google')) {
                $paymentMethodId = 26;
            } elseif (str_contains($pt, 'apple')) {
                $paymentMethodId = 24;
            } elseif ($pt === 'card' || str_contains($pt, 'visa/master') || str_contains($pt, 'visa') || str_contains($pt, 'master')) {
                $paymentMethodId = 2;
            } else {
                throw new \Exception('Unsupported payment method: ' . $order->payment_type);
            }

            $final_price = $order->total;

            if ($final_price <= 0) {
                throw new \Exception('You dont need to pay anything. Your wallet gives the order price.');

                return;
            }

            $http = \Http::withToken($this->token)
                ->post($this->url . '/ExecutePayment', [
                    'CustomerName' => $user->name,
                    'CustomerMobile' => $user->phone_number ?? '55558718',
                    'InvoiceValue' => $final_price,
                    'CallBackUrl' => route('payment.success') . '?order_id=' . $order->id,
                    'Errorurl' => route('payment.error') . '?order_id=' . $order->id,
                    'CustomerReference' => $order->id,
                    'PaymentMethodId' => $paymentMethodId,
                    'NotificationOption' => 'LNK',
                    'DisplayCurrencyIso' => 'KWD',
                ]);

            $response = $http->json();

            // Check if API order succeeded
            if (!isset($response['IsSuccess']) || !$response['IsSuccess']) {
                Log::error($response);
                throw new \Exception($response['Message'] ?? 'Payment initialization failed');
            }

            // Ensure 'PaymentURL' exists
            if (!isset($response['Data']['PaymentURL'])) {
                Log::error($response);
                throw new \Exception('Payment URL not found in response');
            }

            return $response['Data']['PaymentURL'];
        } catch (\Exception $e) {
            throw ValidationException::withMessages(['payment' => 'error with payment gateway', 'message' => $e->getMessage(), 'object' => $e->getTrace()]);
        }
    }

    public function validate(Order $order, ?string $payment_id)
    {
        try {
            if (empty($payment_id)) {
                Log::warning('MyFatoorah validate: missing payment id', ['order_id' => $order->id]);

                return;
            }

            $http = \Http::withToken($this->token)
                ->post($this->url . '/GetPaymentStatus', [
                    'Key' => $payment_id,
                    'KeyType' => 'PaymentId',
                ]);
            $data = $http->json();

            if (!is_array($data) || !isset($data['Data'])) {
                Log::error('MyFatoorah GetPaymentStatus missing Data', [
                    'order_id' => $order->id,
                    'response' => $data,
                ]);

                return;
            }

            $customerRef = $data['Data']['CustomerReference'] ?? null;
            if ($customerRef !== null && (int) $customerRef !== (int) $order->id) {
                Log::warning('MyFatoorah validate: CustomerReference mismatch', [
                    'order_id' => $order->id,
                    'customer_reference' => $customerRef,
                ]);

                return;
            }

            $isSuccess = !empty($data['IsSuccess']);
            $invoiceStatus = $data['Data']['InvoiceStatus'] ?? '';

            if ($isSuccess && $invoiceStatus === 'Paid') {
                if ($order->payment_status == 'paid') {
                    return;
                }

                $order->update([
                    'payment_status' => 'paid',
                ]);

                // No wallet debit here any more — OrderEloquent::store()
                // already took it when the order was created. Debiting again
                // on the callback would charge the balance twice.

                app(ShopifyInventoryService::class)->deductForOrder($order);
                $this->clearCartForUser($order->user_id);
                app(WhatsAppOrderNotificationService::class)->sendSuccessfulOrderNotification($order);
            } else {
                $this->failOrder($order);
            }
        } catch (\Exception $e) {
            Log::error('MyFatoorah validate failed', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Mark an order failed and return any wallet money it consumed.
     *
     * The wallet is debited when the order is created, so an order that never
     * gets paid must give the balance back — otherwise an abandoned card
     * payment silently eats the user's credit.
     *
     * Only refunds on the transition into a failed state, so repeated
     * callbacks for the same order cannot refund twice.
     */
    private function failOrder(Order $order): void
    {
        if ($order->payment_status === Order::PAYMENT_FAILED) {
            return;
        }

        DB::transaction(function () use ($order) {
            $walletAmount = (float) $order->wallet_amount;

            $order->update([
                'payment_status' => Order::PAYMENT_FAILED,
                'status' => Order::STATUS_CANCELLED,
            ]);

            if ($walletAmount <= 0) {
                return;
            }

            $user = User::query()->lockForUpdate()->find($order->user_id);

            if (!$user) {
                return;
            }

            $user->wallet = round((float) $user->wallet + $walletAmount, 2);
            $user->save();

            walletTransaction($user->id, 'refund_order_' . $order->id, $walletAmount, $user->wallet);
        });
    }

    public function error(Order $order, ?string $payment_id = null)
    {
        $verifiedMismatch = false;

        if (!empty($payment_id)) {
            try {
                $http = \Http::withToken($this->token)
                    ->post($this->url . '/GetPaymentStatus', [
                        'Key' => $payment_id,
                        'KeyType' => 'PaymentId',
                    ]);
                $data = $http->json();

                if (is_array($data) && !empty($data['IsSuccess']) && isset($data['Data']['CustomerReference'])) {
                    $ref = (int) $data['Data']['CustomerReference'];
                    if ($ref !== (int) $order->id) {
                        Log::warning('MyFatoorah error callback: payment does not match order', [
                            'order_id' => $order->id,
                            'customer_reference' => $ref,
                        ]);
                        $verifiedMismatch = true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('MyFatoorah error callback: GetPaymentStatus failed', [
                    'order_id' => $order->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($verifiedMismatch) {
            return;
        }

        $this->failOrder($order);
    }

    private function clearCartForUser(int $userId): void
    {
        $cart = Cart::where('user_id', $userId)->first();
        if ($cart) {
            $cart->items()->delete();
            $cart->delete();
        }
    }

    // public function applePay($data, $id)
    // {
    //     Log::channel('myfatoorah')->info('Payment status apple Pay received:', $data);

    //     try {
    //         $order = Order::find($id);
    //         if ($order) {
    //             if ($data["payment_status"] == "paid") {
    //                 $order->update([
    //                     'payment_status' => OrderPaymentStatusEnum::PAID,
    //                 ]);

    //                 $emails = Setting::where("name", "staff_email")->first()->value;
    //                 $emails = array_map('trim', explode(',', $emails));
    //                 foreach ($emails as $email) {
    //                     Mail::to($email)->send(new InvoiceEmail(Order::find($order->id)));
    //                 }

    //                 Webhook::webhook($order);
    //                 $this->pushOrder($order);
    //             } else {
    //                 $order->update([
    //                     'payment_status' => OrderPaymentStatusEnum::UN_PAID,
    //                     'status' => OrderStatusEnum::CANCELLED,
    //                 ]);
    //             }
    //         }
    //         return \responder::success([]);
    //     } catch (\Exception $e) {
    //         throw new Exception('error with payment gateway');
    //     }
    // }

    // public function webhook(array $data)
    // {
    //     Log::channel('myfatoorah')->info('Payment status webhook received:', $data);

    //     // Validate required payload data
    //     if (!$this->validateWebhookPayload($data)) {
    //         return response()->json(['error' => 'Invalid payload'], 400);
    //     }

    //     // Extract data from payload
    //     $invoiceId = $data['Data']['Invoice']['Id'];
    //     $status = $data['Data']['Transaction']['Status'];
    //     $paymentId = $data['Data']['Transaction']['PaymentId'] ?? null;
    //     $orderId = $data['Data']['Invoice']['ExternalIdentifier'] ?? null;

    //     // Process the status change
    //     $this->updatePaymentStatus($invoiceId, $status, $paymentId, $orderId, $data);

    //     return response()->json(['success' => true]);
    // }

    // protected function validateWebhookPayload(array $payload): bool
    // {
    //     if (empty($payload['Data']['Invoice']['Id'])) {
    //         Log::channel('myfatoorah')->error('Missing InvoiceId in webhook payload', $payload);
    //         return false;
    //     }

    //     if (empty($payload['Data']['Invoice']['Status'])) {
    //         Log::channel('myfatoorah')->error('Missing InvoiceStatus in webhook payload', $payload);
    //         return false;
    //     }

    //     return true;
    // }

    // protected function updatePaymentStatus(
    //     string $invoiceId,
    //     string $status,
    //     ?string $paymentId,
    //     ?string $orderId,
    //     array $fullPayload
    // ) {
    //     try {
    //         $order = $this->findOrder($orderId, $invoiceId);
    //         $isWithdraw = false;
    //         if (!$order) {
    //             return;
    //         }

    //         if ($order->payment_status != OrderPaymentStatusEnum::PAID) {
    //             $isWithdraw = true;
    //         }
    //         $newStatus = $this->mapPaymentStatus($status);

    //         if ($newStatus == 'paid') {
    //             $emails = Setting::where("name", "staff_email")->first()->value;
    //             $emails = array_map('trim', explode(',', $emails));
    //             foreach ($emails as $email) {
    //                 Mail::to($email)->send(new InvoiceEmail(Order::find($order->id)));
    //             }
    //         }

    //         $updateData = [
    //             'payment_status' => $newStatus,
    //         ];

    //         // Only update payment_id if it exists and you want to store it
    //         if ($paymentId) {
    //             $updateData['payment_id'] = $paymentId;
    //         }

    //         $order->update($updateData);

    //         Log::channel('myfatoorah')->info("Updated order #{$order->id} to status: {$newStatus}", [
    //             'invoice_id' => $invoiceId,
    //             'original_status' => $status,
    //             'mapped_status' => $newStatus
    //         ]);

    //         if ($newStatus === 'paid') {
    //             if ($isWithdraw) {
    //                 $this->handleSuccessfulPayment($order);
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         Log::channel('myfatoorah')->error("Error processing payment status", [
    //             'invoice_id' => $invoiceId,
    //             'order_id' => $orderId,
    //             'error' => $e->getMessage(),
    //             'exception' => $e
    //         ]);
    //     }
    // }

    // protected function findOrder(?string $orderId, string $invoiceId)
    // {
    //     // First try to find by order ID if available
    //     if ($orderId) {
    //         $order = Order::find($orderId);
    //         if ($order) {
    //             return $order;
    //         }
    //     }

    //     Log::channel('myfatoorah')->error("Order not found", [
    //         'order_id' => $orderId
    //     ]);
    // }

    // protected function mapPaymentStatus(string $status): string
    // {
    //     $statusMap = [
    //         'SUCCESS' => 'paid',
    //         'FAILED' => 'un_paid',
    //         'CANCELED' => 'un_paid',
    //         'AUTHORIZE' => 'un_paid',
    //         // Add other statuses as needed
    //     ];

    //     return $statusMap[$status] ?? 'un_paid';
    // }
}
