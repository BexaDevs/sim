<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkeletonTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customer_without_role_gets_403_on_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_admin_sees_dashboard(): void
    {
        $u = User::factory()->create();
        $u->assignRole('admin');
        $this->actingAs($u)->get('/admin')->assertOk();
    }

    public function test_customer_can_register_and_is_logged_in_without_admin_access(): void
    {
        $this->post('/register', ['name' => 'Ali', 'email' => 'ali@x.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'])
            ->assertRedirect('/app/guide?welcome=1');
        $this->assertAuthenticated();
        $this->get('/admin')->assertForbidden();
    }

    public function test_login_sends_staff_to_admin_and_customers_to_app(): void
    {
        $admin = User::factory()->create(['password' => 'secret-123']);
        $admin->assignRole('admin');
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-123'])->assertRedirect('/admin');
        $this->post('/logout');

        $customer = User::factory()->create(['password' => 'secret-123']);
        $this->post('/login', ['email' => $customer->email, 'password' => 'secret-123'])->assertRedirect('/app');
    }

    public function test_create_admin_command_creates_super_admin(): void
    {
        $this->artisan('simping:create-admin', ['email' => 'a@b.c', 'password' => 'secret-123'])->assertExitCode(0);
        $this->assertTrue(User::where('email', 'a@b.c')->first()->hasRole('super-admin'));
    }
}
