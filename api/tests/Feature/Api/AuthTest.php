<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'admin');

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_expired_token_cannot_access_api(): void
    {
        config(['sanctum.expiration' => 480]);
        $user = User::factory()->create();
        $token = $user->createToken('test-token');
        $token->accessToken->forceFill([
            'created_at' => now()->subMinutes(481),
        ])->save();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_token_within_expiration_can_access_api(): void
    {
        config(['sanctum.expiration' => 480]);
        $user = User::factory()->create();
        $token = $user->createToken('test-token');
        $token->accessToken->forceFill([
            'created_at' => now()->subMinutes(479),
        ])->save();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-pass',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
