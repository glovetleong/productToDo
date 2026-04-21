<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin@test.test|127.0.0.1');
    }

    public function test_login_page_is_accessible_to_guests(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('BestWeb Admin');
    }

    public function test_admin_can_login_with_correct_credentials(): void
    {
        $admin = User::factory()->create([
            'email'    => 'admin@test.test',
            'password' => bcrypt('AdminPass@1'),
            'is_admin' => true,
        ]);

        $this->post('/login', [
            'email'    => 'admin@test.test',
            'password' => 'AdminPass@1',
        ])->assertRedirect('/dashboard');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email'    => 'admin@test.test',
            'password' => bcrypt('CorrectPass@1'),
            'is_admin' => true,
        ]);

        $this->post('/login', [
            'email'    => 'admin@test.test',
            'password' => 'WrongPass@1',
        ])->assertSessionHasErrors('email');
    }

    public function test_non_admin_cannot_login(): void
    {
        User::factory()->create([
            'email'    => 'user@test.test',
            'password' => bcrypt('UserPass@1'),
            'is_admin' => false,
        ]);

        $this->post('/login', [
            'email'    => 'user@test.test',
            'password' => 'UserPass@1',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_authenticated_admin_can_logout(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_authenticated_admin_is_redirected_from_login_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->get('/login')
            ->assertRedirect();
    }

    public function test_unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('admin.login'));
    }
}
