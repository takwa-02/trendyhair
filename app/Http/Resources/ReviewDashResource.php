<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewDashResource extends JsonResource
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
            'title_ar' => $this->translation('ar')->title,
            'title_en' => $this->translation('en')->title,
            'image' => storageUrl($this->image),
            'video' => storageUrl($this->video),
        ];
    }
}
