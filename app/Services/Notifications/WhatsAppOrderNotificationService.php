<?php

namespace App\Services\Notifications;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class WhatsAppOrderNotificationService
{
    public function sendSuccessfulOrderNotification(Order $order): void
    {
        $adminPhone = (string) Setting::valueOf('admin_whatsapp');

        if (empty($adminPhone)) {
            return;
        }

        if (empty(config('services.wawp.instance_id')) || empty(config('services.wawp.access_token'))) {
            Log::warning('WhatsApp config missing. Notification skipped.', [
                'order_id' => $order->id,
            ]);
            return;
        }

        $to = $this->normalizePhone($adminPhone);
        if (empty($to)) {
            Log::warning('Invalid admin_whatsapp value. Notification skipped.', [
                'order_id' => $order->id,
                'admin_whatsapp' => $adminPhone,
            ]);
            return;
        }

        $message = $this->buildOrderMessage($order->fresh(['items', 'city', 'governorate', 'user']));

        try {
            $response = whatsapp($to, $message, (string) $order->id);

            if ($response === null) {
                Log::warning('WhatsApp config missing. Notification skipped.', [
                    'order_id' => $order->id,
                ]);
                return;
            }

            if (!$response->successful()) {
                Log::error('Failed to send WhatsApp order notification.', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Exception sending WhatsApp order notification.', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function buildOrderMessage(Order $order): string
    {
        $lines = [];
        $lines[] = 'New order placed successfully';
        $lines[] = 'Order #: ' . ($order->order_number ?? $order->id);
        $lines[] = 'Customer: ' . ($order->user?->name ?? '-');
        $lines[] = 'Customer Phone: ' . ($order->user?->phone ?? '-');
        $lines[] = 'Payment Type: ' . ($order->payment_type ?? '-');
        $lines[] = 'Payment Status: ' . ($order->payment_status ?? '-');
        $lines[] = 'Governorate: ' . ($order->governorate?->translation()?->name ?? '-');
        $lines[] = 'City: ' . ($order->city?->translation()?->name ?? '-');
        $lines[] = 'Subtotal: ' . (float) $order->subtotal;
        $lines[] = 'Discount: ' . (float) $order->discount;
        $lines[] = 'Delivery: ' . (float) $order->delivery_cost;
        $lines[] = 'Wallet: ' . (float) $order->wallet_amount;
        $lines[] = 'Total: ' . (float) $order->total;

        if (!empty($order->notes)) {
            $lines[] = 'Notes: ' . $order->notes;
        }

        $lines[] = 'Items:';
        foreach ($order->items as $index => $item) {
            $lines[] = ($index + 1) . ') ' . $item->product_name . ' x' . $item->quantity . ' = ' . (float) $item->total;
        }

        return implode("\n", $lines);
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
