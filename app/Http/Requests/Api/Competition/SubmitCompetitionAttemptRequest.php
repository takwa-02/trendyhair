<?php

namespace App\Http\Requests\Api\Competition;

use Illuminate\Foundation\Http\FormRequest;

class SubmitCompetitionAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answers' => 'required|array|min:1',
            'answers.*.competition_question_id' => 'required|integer|distinct:strict|exists:competition_questions,id',
            'answers.*.competition_answer_id' => 'required|integer|exists:competition_answers,id',
            'answers.*.time_spent_seconds' => 'nullable|integer|min:0',
        ];
    }
}
