<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionDashResource extends JsonResource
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
            'question_ar' => $this->translation('ar')->question,
            'question_en' => $this->translation('en')->question,
            'is_active' => $this->is_active,
            'answers' => AnswerDashResource::collection($this->answers),
        ];
    }
}
