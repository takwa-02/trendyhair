<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_uses_the_authenticated_api_user(): void
    {
        $user = User::query()->create([
            'name' => 'API User',
            'phone' => '201000000000',
            'password' => 'password',
            'is_active' => true,
            'is_verify' => true,
        ]);

        Auth::guard('api')->setUser($user);
        Auth::shouldUse('web');

        $this->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('items.id', $user->id)
            ->assertJsonPath('items.phone', $user->phone);
    }
}
