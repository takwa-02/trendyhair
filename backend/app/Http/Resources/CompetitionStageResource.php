<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetitionStageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'question_time' => $this->question_time,
            'prize' => $this->prize,
            'sort_by' => $this->sort_by,
            'stage_number_of_questions' => $this->stage_number_of_questions,
            'questions_count' => $this->whenCounted('active_questions'),
        ];
    }
}
