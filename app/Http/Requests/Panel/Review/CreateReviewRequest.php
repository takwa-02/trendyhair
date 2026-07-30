<?php

namespace App\Http\Requests\Panel\Review;

use Illuminate\Foundation\Http\FormRequest;

class CreateReviewRequest extends FormRequest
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
    public function rules(): array
    {
        return [
            'image' => 'required|image|max:10240',
            'video' => 'required|mimes:mp4,mov,avi|max:10240',

            'translations' => 'required|array',
            'translations.*.language' => 'required|string|max:10',
            'translations.*.title' => 'required|string|max:255',
        ];
    }
}
