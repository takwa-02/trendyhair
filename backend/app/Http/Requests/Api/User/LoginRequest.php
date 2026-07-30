<?php

namespace App\Http\Requests\Api\User;

use App\Http\Requests\Api\User\Concerns\RequiresUserPassportClient;
use App\Http\Requests\CustomFormRequest;

class LoginRequest extends CustomFormRequest
{
    use RequiresUserPassportClient;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge([
            'phone' => 'required|string',
        ], $this->passportRules(requirePassword: true));
    }

    protected function prepareForValidation(): void
    {
        $this->mergePassportUsername();
    }
}
