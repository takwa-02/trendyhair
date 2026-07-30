<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnswerDashResource extends JsonResource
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
            'answer_ar' => $this->translation('ar')->answer,
            'answer_en' => $this->translation('en')->answer,
            'is_correct' => (bool)$this->is_correct,
            'order' => $this->order,
        ];
    }
}
