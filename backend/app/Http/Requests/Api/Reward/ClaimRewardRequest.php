<?php

namespace App\Http\Requests\Api\Reward;

use App\Http\Requests\CustomFormRequest;
use Illuminate\Validation\Rule;

class ClaimRewardRequest extends CustomFormRequest
{
    public function authorize(): bool
    {
        // Authentication is enforced by the api.auth middleware on the route.
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'level' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('rewards.levels', []))),
            ],
        ];
    }
}
