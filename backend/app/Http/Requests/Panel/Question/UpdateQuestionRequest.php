<?php

namespace App\Http\Requests\Panel\Question;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules()
    {
        return [
            'is_active' => 'required|in:0,1',

            // Translations validation
            'translations' => 'required|array|min:1',
            'translations.*.language' => [
                'required',
                'string',
                Rule::in(['en', 'ar']) // Add more languages as needed
            ],
            'translations.*.question' => 'required|string|max:1000',

            // Ensure unique languages for question translations
            'translations' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    $languages = array_column($value, 'language');
                    if (count($languages) !== count(array_unique($languages))) {
                        $fail('Each language can only be used once for question translations.');
                    }
                }
            ],

            // Answers validation
            'answers' => 'required|array|min:1|max:10', // Max 10 answers
            'answers.*.is_correct' => 'required|in:0,1',
            'answers.*.order' => 'required|integer|min:1|max:10',

            // Ensure at least one correct answer
            'answers' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    $correctAnswers = array_filter($value, function ($answer) {
                        return $answer['is_correct'] == 1;
                    });

                    if (count($correctAnswers) === 0) {
                        $fail('At least one answer must be marked as correct.');
                    }

                    if (count($correctAnswers) > 1) {
                        $fail('Only one answer can be marked as correct for multiple choice questions.');
                    }

                    // Check for unique order values
                    $orders = array_column($value, 'order');
                    if (count($orders) !== count(array_unique($orders))) {
                        $fail('Answer order values must be unique.');
                    }
                }
            ],

            // Answer translations validation
            'answers.*.translations' => 'required|array|min:1',
            'answers.*.translations.*.language' => [
                'required',
                'string',
                Rule::in(['en', 'ar']) // Add more languages as needed
            ],
            'answers.*.translations.*.answer' => 'required|string|max:500',

            // Ensure unique languages for each answer's translations
            'answers.*.translations' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    $languages = array_column($value, 'language');
                    if (count($languages) !== count(array_unique($languages))) {
                        $fail('Each language can only be used once for answer translations.');
                    }
                }
            ]
        ];
    }


    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Convert string booleans to integers if needed
        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => (int) $this->is_active
            ]);
        }

        if ($this->has('answers')) {
            $answers = $this->answers;
            foreach ($answers as &$answer) {
                if (isset($answer['is_correct'])) {
                    $answer['is_correct'] = (int) $answer['is_correct'];
                }
                if (isset($answer['order'])) {
                    $answer['order'] = (int) $answer['order'];
                }
            }
            $this->merge(['answers' => $answers]);
        }
    }
}
