<?php

namespace App\Http\Requests\Panel\CompetitionQuestion;

use App\Models\CompetitionQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCompetitionQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'competition_stage_id' => 'required|exists:competition_stages,id',
            'name' => 'required|string|max:255',
            'status' => ['nullable', Rule::in([
                CompetitionQuestion::STATUS_ACTIVE,
                CompetitionQuestion::STATUS_INACTIVE,
            ])],
            'sort_by' => 'nullable|integer|min:0',
        ];
    }
}
