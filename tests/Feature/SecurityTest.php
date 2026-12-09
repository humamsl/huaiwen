<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_output_is_escaped_against_xss(): void
    {
        $this->product(['name' => '<script>alert(1)</script>Evil', 'slug' => 'evil', 'description' => '<img src=x onerror=alert(1)>']);

        $this->get('/products/evil')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;Evil', false);
    }

    public function test_sql_like_input_is_harmless(): void
    {
        $this->product(['name' => 'Normal Product']);

        $this->get("/products?q=' OR 1=1 --")->assertOk()->assertSee('No products found');
        $this->get('/products?q=%25')->assertOk()->assertSee('No products found');
    }

    public function test_permissions_are_enforced_per_role(): void
    {
        $this->actingAs($this->userWithRole('content-editor'));
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/serial-numbers')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/activity-logs')->assertForbidden();

        $this->actingAs($this->userWithRole('admin'));
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_user_management_rules(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($super);
        $adminRole = Role::firstWhere('slug', 'admin');

        // create
        $this->post('/admin/users', ['name' => 'Staff', 'email' => 'staff@example.com', 'role_id' => $adminRole->id, 'is_active' => '1', 'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123'])
            ->assertRedirect(route('admin.users.index'));
        $staff = User::firstWhere('email', 'staff@example.com');
        $this->assertTrue(password_verify('StrongPass123', $staff->password), 'Password must be hashed');
        $this->assertNotSame('StrongPass123', $staff->password);

        // weak password & duplicate email rejected
        $this->post('/admin/users', ['name' => 'X', 'email' => 'staff@example.com', 'role_id' => $adminRole->id, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors(['email', 'password']);

        // cannot delete self or last super admin
        $this->delete("/admin/users/{$super->id}")->assertSessionHas('error');
        $this->assertModelExists($super);

        // edit + delete other
        $this->put("/admin/users/{$staff->id}", ['name' => 'Staff 2', 'email' => 'staff@example.com', 'role_id' => $adminRole->id, 'is_active' => '1'])->assertRedirect();
        $this->assertSame('Staff 2', $staff->fresh()->name);
        $this->delete("/admin/users/{$staff->id}")->assertSessionHas('success');
        $this->assertModelMissing($staff);
    }

    public function test_non_super_admin_cannot_grant_super_admin_role(): void
    {
        $this->seed(RoleSeeder::class);
        Role::where('slug', 'admin')->update(['permissions' => array_keys(config('permissions'))]);
        $manager = $this->userWithRole('admin');

        $this->actingAs($manager)->post('/admin/users', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role_id' => Role::where('slug', Role::SUPER_ADMIN)->value('id'),
            'is_active' => '1', 'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123',
        ])->assertForbidden();
    }

    public function test_role_management(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/roles', ['name' => 'Auditor', 'permissions' => ['logs.view', 'warranties.view']])->assertRedirect();
        $role = Role::firstWhere('slug', 'auditor');
        $this->assertSame(['logs.view', 'warranties.view'], $role->permissions);

        $this->post('/admin/roles', ['name' => 'Bad', 'permissions' => ['root.everything']])->assertSessionHasErrors('permissions.0');
        $this->delete('/admin/roles/'.Role::where('slug', Role::SUPER_ADMIN)->value('id'))->assertSessionHas('error');
        $this->delete("/admin/roles/{$role->id}")->assertSessionHas('success');
    }

    public function test_activity_log_records_changes_without_secrets(): void
    {
        $this->actingAs($this->superAdmin());
        $user = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
        $user->update(['password' => 'AnotherPass123', 'name' => 'Changed']);

        $log = ActivityLog::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->where('action', 'updated')->firstOrFail();
        $this->assertArrayHasKey('name', $log->properties);
        $this->assertArrayNotHasKey('password', $log->properties);
        $this->get('/admin/activity-logs')->assertOk()->assertSee('Updated user');
    }
}
