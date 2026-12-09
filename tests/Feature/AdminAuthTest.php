<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_and_not_indexable(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Sign in')
            ->assertSee('noindex, nofollow', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_guests_are_redirected_from_admin(): void
    {
        foreach (['/admin', '/admin/products', '/admin/serial-numbers', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_administrator_can_login(): void
    {
        $admin = $this->superAdmin(['email' => 'boss@example.com']);

        $this->post('/admin/login', ['email' => 'BOSS@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $admin->id]);
        $this->get('/admin')->assertOk()->assertSee('Total Products');
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        $this->superAdmin(['email' => 'boss@example.com']);

        $this->from('/admin/login')->post('/admin/login', ['email' => 'boss@example.com', 'password' => 'wrong'])
            ->assertRedirect('/admin/login')->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue(ActivityLog::where('action', 'login_failed')->exists());
    }

    public function test_inactive_or_roleless_accounts_cannot_access_admin(): void
    {
        $inactive = $this->superAdmin(['email' => 'off@example.com', 'is_active' => false]);
        $this->post('/admin/login', ['email' => 'off@example.com', 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $noRole = User::factory()->create(['role_id' => null]);
        $this->actingAs($noRole)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_admin_can_logout(): void
    {
        $this->actingAs($this->superAdmin())->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout']);
    }

    public function test_login_is_rate_limited(): void
    {
        $this->superAdmin(['email' => 'boss@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'boss@example.com', 'password' => 'wrong'.$i]);
        }

        $this->post('/admin/login', ['email' => 'boss@example.com', 'password' => 'Password123'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_password_change_requires_current_password_and_strong_password(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin);

        $this->put('/admin/profile/password', ['current_password' => 'nope', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/admin/profile/password', ['current_password' => 'Password123', 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrorsIn('password', 'password');
        $this->put('/admin/profile/password', ['current_password' => 'Password123', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('NewPassword123', $admin->fresh()->password));
    }
}
