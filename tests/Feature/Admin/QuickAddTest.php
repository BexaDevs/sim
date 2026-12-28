<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\LineExtension;
use Tests\Support\MakesLines;
use Tests\TestCase;

class QuickAddTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private function admin(string $role = 'super-admin'): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->assignRole($role));
    }

    private function add(array $over = [])
    {
        return $this->actingAs($this->admin())->post('/admin/customers', ['name' => 'Omar', 'phone_number' => '+90 (555) 123-45-67', 'months' => 12, ...$over]);
    }

    public function test_adds_account_number_and_active_line_and_the_customer_signs_in_with_the_number(): void
    {
        $this->add()->assertSessionHasNoErrors();

        $line = Line::firstOrFail();
        $this->assertSame(['+905551234567', 'active', false], [$line->phone_number, $line->status(), $line->isLinked()]);
        $this->assertEqualsWithDelta(now()->addMonthsNoOverflow(12)->timestamp, $line->expires_at->timestamp, 5);
        $this->assertSame('manual', LineExtension::first()->source);

        $credentials = session('credentials');
        $this->assertSame('905551234567', $credentials['login']);
        $page = $this->get("/admin/customers/{$line->user_id}")->assertOk();
        $this->assertSame($credentials, $page->viewData('page')['props']['credentials']);
        $this->assertNull($this->get("/admin/customers/{$line->user_id}")->viewData('page')['props']['credentials'], 'shown once');
        foreach (['/admin/lines', "/admin/lines/{$line->id}", '/admin/customers?q=5551234', '/admin'] as $url) {
            $this->get($url)->assertOk();
        }

        auth()->logout();
        $this->post('/login', ['email' => '+90 555 123 45 67', 'password' => $credentials['password']])->assertRedirect('/app');
        $this->assertAuthenticatedAs($line->user);
        $this->get('/app')->assertOk();
        $this->get("/app/lines/{$line->id}")->assertOk();
    }

    public function test_the_phone_takes_the_reserved_number_and_keeps_its_period(): void
    {
        $this->add(['months' => 3]);
        $line = Line::firstOrFail();
        $iphone = $this->makeReceiver($line->user);
        $code = $this->actingAs($this->admin())->postJson("/admin/customers/{$line->user_id}/pairing-code")->assertCreated()->json('code');
        auth()->logout();

        $res = $this->postJson('/api/sender/pair', ['code' => $code, 'device_name' => 'OPPO', 'app_version' => '1.0.4', 'sims' => [['subscription_id' => 7, 'slot_index' => 0, 'carrier' => 'Turkcell']]])->assertCreated();

        $this->assertSame(1, Line::count());
        $res->assertJsonPath('lines.0.id', $line->id)->assertJsonPath('lines.0.label', '+905551234567')->assertJsonPath('lines.0.status', 'active');
        $this->assertSame($line->expires_at->timestamp, $line->fresh()->expires_at->timestamp);
        $this->assertSame([$iphone->id], $line->fresh()->activeReceivers()->pluck('id')->all());
    }

    public function test_adds_a_number_to_an_existing_customer_with_their_devices(): void
    {
        $customer = User::factory()->create();
        $this->makeReceiver($customer);

        $this->actingAs($this->admin())->post("/admin/customers/{$customer->id}/lines", ['phone_number' => '٠٥٥٥١١١٢٢٣٣', 'months' => 6])->assertSessionHasNoErrors();
        $line = Line::firstOrFail();
        $this->assertSame('05551112233', $line->phone_number);
        $this->assertCount(1, $line->activeReceivers());

        $this->post("/admin/customers/{$customer->id}/lines", ['phone_number' => '05551112233', 'months' => 6])->assertSessionHasErrors('phone_number');
        $this->put("/admin/lines/{$line->id}", ['label' => 'Shop', 'phone_number' => '0555 999 88 77'])->assertSessionHasNoErrors();
        $this->assertSame(['Shop', '05559998877'], [$line->fresh()->label, $line->fresh()->phone_number]);
        $this->delete("/admin/lines/{$line->id}")->assertRedirect();
        $this->assertSame(0, Line::count());

        $linked = $this->makeLine($customer);
        $this->deleteJson("/admin/lines/{$linked->id}")->assertUnprocessable();
    }

    public function test_bad_input_creates_nothing(): void
    {
        $this->add(['phone_number' => 'abc'])->assertSessionHasErrors('phone_number');
        $this->add(['months' => 0])->assertSessionHasErrors('months');
        $this->add(['email' => '123456@'.parse_url(config('app.url'), PHP_URL_HOST)])->assertSessionHasErrors('email');
        $this->assertSame(0, Line::count());
    }

    public function test_view_only_staff_and_customers_cannot_use_it(): void
    {
        $customer = User::factory()->create();
        foreach ([$this->admin('admin'), $customer] as $who) {
            foreach (['/admin/customers', "/admin/customers/{$customer->id}/lines", "/admin/customers/{$customer->id}/password", "/admin/customers/{$customer->id}/pairing-code"] as $url) {
                $this->actingAs($who)->post($url)->assertForbidden();
            }
        }
    }

    public function test_password_reset_works_for_customers_but_never_for_staff(): void
    {
        $customer = User::factory()->create();
        $boss = $this->admin();
        $manager = $this->admin('admin');
        $manager->givePermissionTo('lines.manage');

        $this->actingAs($manager)->post("/admin/customers/{$boss->id}/password")->assertForbidden();
        $this->post("/admin/customers/{$boss->id}/pairing-code")->assertForbidden();
        $this->post("/admin/customers/{$customer->id}/password")->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check(session('credentials')['password'], $customer->fresh()->password));
    }

    public function test_nobody_can_register_an_address_reserved_for_numbers(): void
    {
        $email = '905551234567@'.parse_url(config('app.url'), PHP_URL_HOST);
        $this->post('/register', ['name' => 'x', 'email' => $email, 'password' => 'password1', 'password_confirmation' => 'password1'])->assertSessionHasErrors('email');
    }
}
