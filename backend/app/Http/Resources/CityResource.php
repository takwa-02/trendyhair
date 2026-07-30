<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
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
            'governorate_id' => $this->governorate_id,
            'delivery_cost' => $this->delivery_cost,
            'is_active' => $this->is_active,
        ];
    }
}
