<?php

namespace App\Http\Requests\Api\User;

use App\Http\Requests\Api\User\Concerns\RequiresUserPassportClient;
use App\Http\Requests\CustomFormRequest;

class RegisterRequest extends CustomFormRequest
{
    use RequiresUserPassportClient;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|string|min:6|max:20',
        ], $this->passportRules());
    }

    protected function prepareForValidation(): void
    {
        $this->mergePassportUsername();
    }

    public function attributes()
    {
        return [
            'name' => __('app.name'),
            'phone' => __('app.phone'),
        ];
    }
}
