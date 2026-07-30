<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BannerDashResource extends JsonResource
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
            'title_en' => $this->translation('en')->title,
            'title_ar' => $this->translation('ar')->title,
            'image' => storageUrl($this->image),
            'url' => $this->url,
            'position' => $this->position,
            'is_active' => $this->is_active,
        ];
    }
}
