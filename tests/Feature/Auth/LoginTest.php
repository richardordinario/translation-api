<?php

namespace Tests\Feature\Auth;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_exchange_credentials_for_a_bearer_token(): void
    {
        User::factory()->create([
            'email' => 'api@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api@example.com',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['token_type', 'access_token', 'expires_at']);

        $this->assertDatabaseCount('api_tokens', 1);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'api@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'api@example.com',
            'password' => 'wrong-password',
            'device_name' => 'phpunit',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::factory()->create([
            'email' => 'api@example.com',
            'password' => 'password',
        ]);

        $plainTextToken = 'logout-test-token';

        $token = $user->apiTokens()->create([
            'name' => 'phpunit',
            'token' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDay(),
        ]);

        $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer '.$plainTextToken,
        ])->assertNoContent();

        $this->assertDatabaseMissing('api_tokens', [
            'id' => $token->id,
        ]);
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
