<?php

namespace App\Http\Requests\Panel\CompetitionQuestion;

use App\Models\CompetitionQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompetitionQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'competition_stage_id' => 'sometimes|exists:competition_stages,id',
            'name' => 'sometimes|required|string|max:255',
            'status' => ['sometimes', Rule::in([
                CompetitionQuestion::STATUS_ACTIVE,
                CompetitionQuestion::STATUS_INACTIVE,
            ])],
            'sort_by' => 'sometimes|integer|min:0',
        ];
    }
}
