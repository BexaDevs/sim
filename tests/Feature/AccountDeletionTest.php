<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_and_deletion_pages_are_public(): void
    {
        $this->get('/privacy')->assertOk()->assertInertia(fn ($p) => $p->component('Legal/Privacy', false));
        $this->get('/account/delete')->assertOk()->assertInertia(fn ($p) => $p->component('Legal/DeleteAccount', false));
    }

    public function test_customer_deletes_own_account_with_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('right-password-1')]);

        $this->actingAs($user)->deleteJson('/app/api/account', ['password' => 'wrong'])->assertStatus(422);
        $this->assertModelExists($user);

        $this->actingAs($user)->deleteJson('/app/api/account', ['password' => 'right-password-1'])->assertNoContent();
        $this->assertModelMissing($user);
        $this->assertGuest();
    }

    public function test_staff_cannot_delete_themselves_here(): void
    {
        $admin = User::factory()->create(['password' => Hash::make('right-password-1')]);
        $admin->assignRole('super-admin');

        $this->actingAs($admin)->deleteJson('/app/api/account', ['password' => 'right-password-1'])->assertForbidden();
        $this->assertModelExists($admin);
    }
}
