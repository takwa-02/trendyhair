<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetitionAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'competition_stage_id' => $this->competition_stage_id,
            'status' => $this->status,
            'correct_answers' => $this->correct_answers,
            'total_questions' => $this->total_questions,
            'prize_earned' => $this->prize_earned,
            'wallet_credited' => $this->wallet_credited,
            'started_at' => $this->started_at?->format('Y-m-d H:i:s'),
            'completed_at' => $this->completed_at?->format('Y-m-d H:i:s'),
            'stage' => new CompetitionStageResource($this->whenLoaded('stage')),
            'answers' => $this->whenLoaded('answers'),
        ];
    }
}
