<?php

namespace App\Http\Requests\Panel\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => 'required_without:username|string',
            'username' => 'required_without:phone|string',
            'password' => 'required|string',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'grant_type' => 'required|in:password',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone') && ! $this->filled('username')) {
            $this->merge(['username' => $this->phone]);
        }
    }
}
