<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GovernorateDashResource extends JsonResource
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
            'is_active' => $this->is_active,
            // 'cities' => $this->cities ? CityDashResource::collection($this->cities) : [],
        ];
    }
}
