<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lightweight product row for listings (home, index, category, brand, favorites, packages).
 * All data is read from the local DB; omits heavy fields (full description, gallery).
 * Use {@see ProductResource} for the single-product ("show") endpoint.
 */
class ProductListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->translation()->name,
            'sku' => $this->sku,
            'main_image' => storageUrl($this->main_image),
            'price' => (float) $this->price,
            'discounted_price' => $this->discounted_price ? (float) $this->discounted_price : null,
            'current_price' => $this->discounted_price ? (float) $this->discounted_price : (float) $this->price,
            'has_discount' => !is_null($this->discounted_price) && $this->discounted_price < $this->price,
            'quantity' => $this->quantity,
            'in_stock' => $this->quantity > 0,
            'stock_status' => $this->quantity > 0 ? 'In Stock' : 'Out of Stock',

            'brand' => $this->brand
                ? [
                    'id' => $this->brand->id,
                    'name' => $this->brand->translation()->name,
                ]
                : empObj(),
            'category' => $this->category
                ? [
                    'id' => $this->category->id,
                    'name' => $this->category->translation()->name,
                ]
                : empObj(),

            'is_favorite' => (bool) $this->is_favorite,
            'is_active' => (bool) $this->is_active,
            'is_recently' => (bool) $this->is_recently,
        ];
    }
}
