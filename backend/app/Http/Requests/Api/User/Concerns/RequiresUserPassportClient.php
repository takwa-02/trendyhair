<?php

namespace App\Http\Requests\Api\User\Concerns;

trait RequiresUserPassportClient
{
    protected function passportRules(bool $requirePassword = false): array
    {
        $rules = [
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'grant_type' => 'required|in:password',
        ];

        if ($requirePassword) {
            $rules['password'] = 'required|string|min:6|max:20';
        }

        return $rules;
    }

    protected function mergePassportUsername(): void
    {
        if ($this->filled('phone') && ! $this->filled('username')) {
            $this->merge(['username' => $this->phone]);
        }
    }
}
