<?php

namespace App\Http\Requests\Panel\CompetitionAnswer;

use App\Models\CompetitionAnswer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCompetitionAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'competition_question_id' => 'required|exists:competition_questions,id',
            'name' => 'required|string|max:255',
            'status' => ['nullable', Rule::in([
                CompetitionAnswer::STATUS_ACTIVE,
                CompetitionAnswer::STATUS_INACTIVE,
            ])],
            'sort_by' => 'nullable|integer|min:0',
            'is_correct' => 'nullable|boolean',
        ];
    }
}
