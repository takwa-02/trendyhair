<?php

namespace App\Http\Requests\Panel\CompetitionAnswer;

use App\Models\CompetitionAnswer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompetitionAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'competition_question_id' => 'sometimes|exists:competition_questions,id',
            'name' => 'sometimes|required|string|max:255',
            'status' => ['sometimes', Rule::in([
                CompetitionAnswer::STATUS_ACTIVE,
                CompetitionAnswer::STATUS_INACTIVE,
            ])],
            'sort_by' => 'sometimes|integer|min:0',
            'is_correct' => 'sometimes|boolean',
        ];
    }
}
