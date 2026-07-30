<?php

namespace App\Http\Requests\Panel\CompetitionStage;

use App\Models\CompetitionStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCompetitionStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'status' => ['nullable', Rule::in([
                CompetitionStage::STATUS_DRAFT,
                CompetitionStage::STATUS_READY,
                CompetitionStage::STATUS_ACTIVE,
                CompetitionStage::STATUS_INACTIVE,
            ])],
            'question_time' => 'nullable|integer|min:1',
            'prize' => 'nullable|numeric|min:0',
            'sort_by' => 'nullable|integer|min:0',
            'stage_number_of_questions' => 'nullable|integer|min:1',
        ];
    }
}
