<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetitionQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sort_by' => $this->sort_by,
            'answers' => CompetitionAnswerResource::collection($this->whenLoaded('answers')),
        ];
    }
}
