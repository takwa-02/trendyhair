<?php

namespace App\Http\Requests\Api\User;

use App\Http\Requests\CustomFormRequest;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends CustomFormRequest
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
        $userId = authApiId();
        return [
            'name'                  => 'nullable|string|max:255',
            'email'                => 'nullable|email|unique:users,email,' . $userId,
            'phone'                => 'nullable|max:15|min:5|starts_with:+|unique:users,phone,' . $userId,
            'lang'                 => 'nullable|string|in:en,ar', // Example for language
        ];
    }

    /**
     * Custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name'                 => __('app.name'),
            'email'                => __('app.email'),
            'phone'                => __('app.phone'),
            'lang'                 => __('app.language'),
        ];
    }
}

