<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityDashResource extends JsonResource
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
            'name_en' => $this->translation('en')->name,
            'name_ar' => $this->translation('ar')->name,
            'delivery_cost' => $this->delivery_cost,
            'order_limit' => $this->order_limit,
            'is_active' => $this->is_active,
            'governorate' => $this->governorate ? new GovernorateDashResource($this->governorate) : empObj(),
        ];
    }
}
