<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetitionAnswerDashResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'competition_question_id' => $this->competition_question_id,
            'question' => $this->whenLoaded('question', fn () => [
                'id' => $this->question->id,
                'name' => $this->question->name,
            ]),
            'name' => $this->name,
            'status' => $this->status,
            'sort_by' => $this->sort_by,
            'is_correct' => $this->is_correct,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
