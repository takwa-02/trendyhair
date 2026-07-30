<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\OrderDashResource;
use App\Models\Cart;
use App\Models\City;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Notifications\WhatsAppOrderNotificationService;
use App\Services\Shopify\ShopifyInventoryService;
use Exception;
use App\Repositories\Uploader;
use Illuminate\Support\Facades\DB;

class OrderEloquent extends Uploader
{

    /**
     * @var Order
     */
    private $model;

    /**
     * @param Order $model
     */
    public function __construct(Order $model)
    {
        $this->model = $model;
    }

    function index($request, $userId = null)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $orderStatuses = [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PROCESSING,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERED,
                Order::STATUS_CANCELLED,
                Order::STATUS_REFUNDED,
                Order::STATUS_COMPLETED,
            ];
            $paymentStatuses = [
                Order::PAYMENT_PENDING,
                Order::PAYMENT_PAID,
                Order::PAYMENT_FAILED,
                Order::PAYMENT_REFUNDED,
            ];

            $query = $this->model->orderBy('created_at', 'desc')
                ->when($userId !== null, function ($q) {
                    $q->where('payment_status', '!=', Order::PAYMENT_PENDING);
                })
                ->when($userId, function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                })

                ->when(
                    ! empty($request['status']) && in_array($request['status'], $orderStatuses, true),
                    function ($q) use ($request) {
                        $q->where('status', $request['status']);
                    }
                )
                ->when(
                    ! empty($request['payment_status'])
                    && in_array($request['payment_status'], $paymentStatuses, true),
                    function ($q) use ($request) {
                        $q->where('payment_status', $request['payment_status']);
                    }
                )
                ->when(isset($request['from']), function ($q) use ($request) {
                    $q->whereDate('created_at', '>=', $request['from']);
                })
                ->when(isset($request['to']), function ($q) use ($request) {
                    $q->whereDate('created_at', '<=', $request['to']);
                })->when(isset($request['search']), function ($q) use ($request) {
                    $searchTerm = $request['search'];
                    $q->where(function ($query) use ($searchTerm) {
                        $query->where('order_number', 'LIKE', "%{$searchTerm}%")
                            ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                                $userQuery->where('name', 'LIKE', "%{$searchTerm}%")
                                    ->orWhere('phone', 'LIKE', "%{$searchTerm}%");
                            });
                    });
                });

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $orders = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => OrderDashResource::collection($orders),
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];
            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function show($id, $userId = null)
    {
        try {
            $order = $this->model->when($userId, function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })->find($id);
            return response_api(true, 200, null, new OrderDashResource($order));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function changeStatus($request, $id)
    {
        try {
            $order = $this->model->find($id);
            if (!$order) {
                return response_api(false, 400, 'Not found order', empObj());
            }

            $order->update([
                'status' => $request['status'],
            ]);

            return response_api(true, 200, null, new OrderDashResource($order));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function store($request)
    {

        $user = authApi();

        // Get user's active cart
        $cart = Cart::where('user_id', $user->id)
            ->with(['items.product'])
            ->first();

        if (!$cart) {
            return response_api(false, 400, 'Your cart is empty.', empObj());
        }

        if ($cart->items->isEmpty()) {
            return response_api(false, 400, 'Your cart is empty.', empObj());
        }

        $paymentType = $this->normalizePaymentType((string) $request->payment_type);
        $allowedPaymentTypes = [
            Order::PAYMENT_CASH,
            Order::PAYMENT_CARD,
            Order::PAYMENT_WALLET,
            Order::PAYMENT_ONLINE,
            'knet',
            'Visa/Master',
            'Google Pay',
            'apple_pay',
        ];
        if (!in_array($paymentType, $allowedPaymentTypes, true)) {
            return response_api(false, 422, 'Invalid payment_type.', empObj());
        }

        $walletAmount = 0;
        if ($request->use_wallet) {
            $walletAmount = min($cart->total_amount, $user->wallet);
            if ($walletAmount < $cart->total_amount && $paymentType === Order::PAYMENT_WALLET) {
                return response_api(false, 400, 'Insufficient wallet balance for full payment.', empObj());
            }
        }

        $city = City::find($request->city_id);


        // Calculate total manually
        $subtotal = $cart->subtotal;
        $discount = $cart->discount_amount + $cart->coupon_discount;
        $deliveryCost = $city->delivery_cost;

        // Calculate final total
        $total = max(0, $subtotal - $discount + $deliveryCost - $walletAmount);

        if ($total < 0) {
            $total = 0;
        }

        DB::beginTransaction();

        try {
            $order = $this->model->create([
                'user_id' => $user->id,
                'governorate_id' => $request->governorate_id,
                'city_id' => $request->city_id,
                'subtotal' => $cart->subtotal,
                'discount' => $cart->discount_amount + $cart->coupon_discount,
                'delivery_cost' => $city->delivery_cost,
                'use_wallet' => $request->use_wallet ?? false,
                'wallet_amount' => $request->use_wallet ? $request->wallet_amount : 0,
                'payment_type' => $paymentType,
                'payment_status' => $paymentType === Order::PAYMENT_CASH ? Order::PAYMENT_PAID : Order::PAYMENT_PENDING,
                'status' => Order::STATUS_PENDING,
                'notes' => $request->notes,
                'total' => $total,
            ]);


            foreach ($cart->items as $cartItem) {
                $shopifyProductId = (int) ($cartItem->product->shopify_product_id ?? 0);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'shopify_product_id' => $shopifyProductId > 0 ? $shopifyProductId : null,
                    'product_name' => $cartItem->product->translation()->name,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->discounted_price ?? $cartItem->unit_price,
                    'total' => $cartItem->total_price,
                ]);
            }

            if ($order->wallet_amount > 0) {
                if ($order->payment_type == 'cash') {
                    $wallet_transaction = $user->wallet;
                    $deductible_amount = min($order->subtotal, $user->wallet, $order->wallet_amount);
                    walletTransaction($user->id, 'payment_order', -$deductible_amount, $wallet_transaction);
                    $user->wallet -= $deductible_amount;
                    $user->save();
                } elseif ($order->payment_type == 'wallet') {
                    $wallet_transaction = $user->wallet;
                    $deductible_amount = min($order->subtotal, $user->wallet, $order->wallet_amount);
                    walletTransaction($user->id, 'payment_order', -$deductible_amount, $wallet_transaction);
                    $user->wallet -= $deductible_amount;
                    $user->save();
                }
            }

            $paymentUrl = null;
            $needsMyfatoorah = $order->payment_type == 'knet'
                || $order->payment_type == 'apple_pay'
                || $order->payment_type == 'Visa/Master'
                || $order->payment_type == 'Google Pay'
                || $order->payment_type == Order::PAYMENT_CARD;

            if ($needsMyfatoorah) {
                $paymentService = new \App\Services\Payment\MyfatoorahService();
                $paymentUrl = $paymentService->getPaymentUrl($order);
            }

            if (!$needsMyfatoorah) {
                $cart->items()->delete();
                $cart->delete();
            }

            DB::commit();

            if ($order->payment_status === Order::PAYMENT_PAID) {
                app(ShopifyInventoryService::class)->deductForOrder($order);
                app(WhatsAppOrderNotificationService::class)->sendSuccessfulOrderNotification($order);
            }

            return response_api(true, 200, null, [
                'payment_url' => $paymentUrl,
                'payment_status' => $order->payment_status,
                'total' => $order->total,
            ]);

            // return response_api(true, 200, null, $order);
        } catch (\Exception $e) {
            DB::rollBack();
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    /**
     * Map API labels (e.g. "visa") to values allowed by orders.payment_type enum.
     */
    private function normalizePaymentType(string $paymentType): string
    {
        $key = strtolower(preg_replace('/[\s\/_\-]+/', '', trim($paymentType)));

        $aliases = [
            'knet' => 'knet',
            'visa' => Order::PAYMENT_CARD,
            'mastercard' => Order::PAYMENT_CARD,
            'master' => Order::PAYMENT_CARD,
            'debitcard' => Order::PAYMENT_CARD,
            'visamaster' => Order::PAYMENT_CARD,
            'applepay' => 'apple_pay',
            'googlepay' => 'Google Pay',
        ];

        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        $canonical = [
            Order::PAYMENT_CASH,
            Order::PAYMENT_CARD,
            Order::PAYMENT_WALLET,
            Order::PAYMENT_ONLINE,
            'knet',
            'Visa/Master',
            'Google Pay',
            'apple_pay',
        ];

        foreach ($canonical as $value) {
            if (strcasecmp($paymentType, $value) === 0) {
                return $value;
            }
        }

        return $paymentType;
    }
}
