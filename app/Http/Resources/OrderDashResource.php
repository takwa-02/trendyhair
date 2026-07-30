<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDashResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->header('lang') === 'ar' ? 'ar' : 'en';

        return [
            'id'                    => $this->id,
            'order_number'          => $this->order_number,
            'subtotal'              => $this->subtotal,
            'discount'              => $this->discount,
            'delivery_cost'         => $this->delivery_cost,
            'use_wallet'            => $this->use_wallet,
            'wallet_amount'         => $this->wallet_amount,
            'payment_type'          => $this->payment_type,
            'payment_status'        => $this->translatePaymentStatus((string) $this->payment_status, $locale),
            'status'                => $this->translateOrderStatus((string) $this->status, $locale),
            'notes'                 => $this->notes,
            'total'                 => $this->total,
            'items_count'           => $this->items ? $this->items->count() : 0,
            'created_at'            => $this->created_at,
            'governorate'           => $this->governorate ? new GovernorateResource($this->governorate) : empObj(),
            'city'                  => $this->city ? new CityResource($this->city) : empObj(),
            'user'                  => $this->user ? new ProfileResource($this->user) : empObj(),
            'items'                 => $this->items ? OrderItemDashResource::collection($this->items) : emptyArray(),
        ];
    }

    private function translatePaymentStatus(string $status, string $locale): string
    {
        $map = [
            'en' => [
                'pending' => 'Pending',
                'paid' => 'Paid',
                'failed' => 'Failed',
                'refunded' => 'Refunded',
            ],
            'ar' => [
                'pending' => 'قيد الانتظار',
                'paid' => 'مدفوع',
                'failed' => 'فشل الدفع',
                'refunded' => 'مسترد',
            ],
        ];

        return $map[$locale][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    private function translateOrderStatus(string $status, string $locale): string
    {
        $map = [
            'en' => [
                'pending' => 'Pending',
                'confirmed' => 'Confirmed',
                'processing' => 'Processing',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered',
                'cancelled' => 'Cancelled',
                'refunded' => 'Refunded',
                'completed' => 'Completed',
            ],
            'ar' => [
                'pending' => 'قيد الانتظار',
                'confirmed' => 'مؤكد',
                'processing' => 'قيد التجهيز',
                'shipped' => 'تم الشحن',
                'delivered' => 'تم التسليم',
                'cancelled' => 'ملغي',
                'refunded' => 'مسترد',
                'completed' => 'مكتمل',
            ],
        ];

        return $map[$locale][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}
