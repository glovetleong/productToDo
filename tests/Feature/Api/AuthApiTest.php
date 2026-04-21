<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@bestweb.test|127.0.0.1');
    }

    // ------------------------------------------------------------------ login

    public function test_admin_can_login_and_receive_token(): void
    {
        $admin = User::factory()->create([
            'email'    => 'admin@test.test',
            'password' => bcrypt('Secret@2024!'),
            'is_admin' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'admin@test.test',
            'password' => 'Secret@2024!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'token_type', 'expires_in'])
            ->assertJsonFragment(['token_type' => 'Bearer']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email'    => 'admin2@test.test',
            'password' => bcrypt('CorrectPass@1'),
            'is_admin' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'admin2@test.test',
            'password' => 'WrongPass@1',
        ]);

        $response->assertStatus(401)
            ->assertJsonFragment(['message' => 'Invalid credentials.']);
    }

    public function test_login_forbidden_for_non_admin_user(): void
    {
        User::factory()->create([
            'email'    => 'user@test.test',
            'password' => bcrypt('UserPass@1'),
            'is_admin' => false,
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'user@test.test',
            'password' => 'UserPass@1',
        ]);

        $response->assertStatus(403);
    }

    public function test_login_returns_422_for_missing_fields(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_returns_422_for_invalid_email(): void
    {
        $this->postJson('/api/login', [
            'email'    => 'not-an-email',
            'password' => 'SomePass@1',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_rejects_password_under_8_chars(): void
    {
        $this->postJson('/api/login', [
            'email'    => 'admin@test.test',
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    // ----------------------------------------------------------------- logout

    public function test_authenticated_admin_can_logout(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin, ['admin']);

        $this->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Logged out successfully.']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/products')
            ->assertStatus(401);
    }
}
