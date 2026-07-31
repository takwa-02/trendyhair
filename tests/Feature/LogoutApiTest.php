<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LogoutApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_passport_tokens_without_requiring_an_fcm_model(): void
    {
        $user = User::query()->create([
            'name' => 'Logout User',
            'phone' => '201000000002',
            'password' => 'password',
            'is_active' => true,
            'is_verify' => true,
        ]);

        DB::table('oauth_access_tokens')->insert([
            'id' => 'access-token-id',
            'user_id' => $user->id,
            'client_id' => 'a10c4102-9d0e-40ff-a301-8de8881779ac',
            'revoked' => false,
        ]);
        DB::table('oauth_refresh_tokens')->insert([
            'id' => 'refresh-token-id',
            'access_token_id' => 'access-token-id',
            'revoked' => false,
        ]);

        Auth::guard('api')->setUser($user);
        Auth::shouldUse('web');

        $this->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('statusCode', 200);

        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => 'access-token-id',
            'revoked' => true,
        ]);
        $this->assertDatabaseHas('oauth_refresh_tokens', [
            'id' => 'refresh-token-id',
            'revoked' => true,
        ]);
    }
}
