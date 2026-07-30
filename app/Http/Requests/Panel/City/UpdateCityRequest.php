<?php

namespace App\Http\Requests\Panel\City;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCityRequest extends FormRequest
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
            'is_active' => 'boolean',
            'delivery_cost' => 'required',
            'order_limit' => 'required',

            'translations' => 'required|array',
            'translations.*.language' => 'required|string|max:10',
            'translations.*.name' => 'required|string|max:255',
        ];
    }
}
