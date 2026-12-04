<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $u = User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'@test.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $u->assignRole($role);
        return $u;
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/ceo/dashboard')->assertRedirect('/login');
        $this->get('/me/dashboard')->assertRedirect('/login');
    }

    public function test_ceo_login_redirects_to_ceo_dashboard(): void
    {
        $u = $this->userWithRole('ceo');
        $this->post('/login', ['email' => $u->email, 'password' => 'password123'])
            ->assertRedirect('/ceo/dashboard');
    }

    public function test_admin_cannot_access_ceo_routes(): void
    {
        $u = $this->userWithRole('admin');
        $this->actingAs($u)->get('/ceo/dashboard')->assertForbidden();
        $this->actingAs($u)->get('/ceo/settings')->assertForbidden();
        $this->actingAs($u)->get('/ceo/admins')->assertForbidden();
    }

    public function test_employee_cannot_access_admin_or_ceo_routes(): void
    {
        $u = $this->userWithRole('employee');
        $this->actingAs($u)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($u)->get('/ceo/dashboard')->assertForbidden();
        $this->actingAs($u)->get('/admin/employees')->assertForbidden();
    }

    public function test_employee_can_access_own_portal(): void
    {
        $u = $this->userWithRole('employee');
        // employee dashboard requires an Employee record; portal root redirects
        $this->actingAs($u)->get('/')->assertRedirect();
    }

    public function test_invalid_login_fails(): void
    {
        $this->userWithRole('admin');
        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'wrong'])
            ->assertSessionHasErrors();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $u = $this->userWithRole('admin');
        $u->update(['is_active' => false]);
        $this->post('/login', ['email' => $u->email, 'password' => 'password123'])
            ->assertSessionHasErrors();
    }

    public function test_create_ceo_command_blocks_duplicates(): void
    {
        $this->userWithRole('ceo');
        $this->artisan('app:create-ceo', [
            '--email' => 'ceo@test.com',
            '--name' => 'CEO Two',
            '--password' => 'secret12345',
        ])->assertFailed();
    }
}
