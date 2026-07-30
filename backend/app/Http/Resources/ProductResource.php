<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->translation()->name,
            'sku' => $this->sku,
            'description' => $this->translation()->description,
            'main_image' => storageUrl($this->main_image),
            'price' => (float) $this->price,
            'discounted_price' => $this->discounted_price ? (float) $this->discounted_price : null,
            'current_price' => $this->discounted_price ? (float) $this->discounted_price : (float) $this->price,
            'has_discount' => !is_null($this->discounted_price) && $this->discounted_price < $this->price,
            'quantity' => $this->quantity,
            'in_stock' => $this->quantity > 0,
            'stock_status' => $this->quantity > 0 ? 'In Stock' : 'Out of Stock',

            'images' => $this->images->map(fn($img) => [
                'id' => $img->id,
                'image' => storageUrl($img->image),
                // 'sort_order' => (int) $img->sort_order,
            ])->values(),

            'brand' => $this->brand ? new BrandResource($this->brand) : empObj(),
            'category' => $this->category ? new CategoryResource($this->category) : empObj(),
            'is_favorite' => (bool) $this->is_favorite,
            'is_active' => (bool) $this->is_active,
            'is_recently' => (bool) $this->is_recently,
        ];
    }
}
