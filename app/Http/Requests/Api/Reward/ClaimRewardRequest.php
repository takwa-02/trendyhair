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

    protected function prepareForValidation(): void
    {
        $level = $this->input('level');
        $configuredLevels = (array) config('rewards.levels', []);

        if (is_string($level) && array_key_exists($level, $configuredLevels)) {
            return;
        }

        if (! is_numeric($level)) {
            return;
        }

        foreach ($configuredLevels as $levelKey => $amount) {
            if ((float) $level === (float) $amount) {
                $this->merge(['level' => $levelKey]);

                return;
            }
        }
    }
}
