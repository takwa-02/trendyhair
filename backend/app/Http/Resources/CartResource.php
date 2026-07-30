<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'tax_amount' => (float) $this->tax_amount,
            'shipping_amount' => (float) $this->shipping_amount,
            'total_amount' => (float) $this->total_amount,
            // 'coupon_code' => $this->coupon_code,
            // 'coupon_discount' => (float) $this->coupon_discount,
            'is_empty' => $this->is_empty,
            'total_items' => $this->total_items,
            'items' => $this->items ? CartItemResource::collection($this->items) : emptyArray(),
            'item_counts' => [
                'total' => $this->total_items,
                'unique' => $this->items ? $this->items->count() : 0,
            ],
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('Y-m-d H:i:s') : null,
        ];
    }
}
