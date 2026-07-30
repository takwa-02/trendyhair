<?php

namespace App\Http\Requests\Panel\CompetitionStage;

use App\Models\CompetitionStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompetitionStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'status' => ['sometimes', Rule::in([
                CompetitionStage::STATUS_DRAFT,
                CompetitionStage::STATUS_READY,
                CompetitionStage::STATUS_ACTIVE,
                CompetitionStage::STATUS_INACTIVE,
            ])],
            'question_time' => 'sometimes|integer|min:1',
            'prize' => 'sometimes|numeric|min:0',
            'sort_by' => 'sometimes|integer|min:0',
            'stage_number_of_questions' => 'sometimes|nullable|integer|min:1',
        ];
    }
}
