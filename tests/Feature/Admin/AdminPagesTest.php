<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Modules\Billing\Models\LineExtension;
use Modules\Billing\Models\UsdtTransfer;
use Modules\Billing\Models\Voucher;
use Modules\Lines\Models\Line;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;
use Tests\Support\MakesLines;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private function superAdmin(): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->assignRole('super-admin'));
    }

    private function viewer(): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    }

    public function test_admin_can_extend_line_manually_and_it_is_logged(): void
    {
        $admin = $this->superAdmin();
        $line = $this->makeLine(User::factory()->create(), attrs: ['expires_at' => null]);

        $this->actingAs($admin)->post("/admin/lines/{$line->id}/extend", ['months' => 2, 'note' => 'cash at shop'])->assertRedirect();

        $this->assertSame('active', $line->fresh()->status());
        $log = LineExtension::firstOrFail();
        $this->assertSame(['manual', 2, 'cash at shop', $admin->id], [$log->source, $log->months, $log->note, $log->admin_id]);

        $this->actingAs($this->viewer())->post("/admin/lines/{$line->id}/extend", ['months' => 1])->assertForbidden();
    }

    public function test_admin_without_billing_manage_cannot_generate_vouchers(): void
    {
        $this->actingAs($this->viewer())->get('/admin/billing/vouchers')->assertOk();
        $this->actingAs($this->viewer())->post('/admin/billing/vouchers', ['count' => 5, 'months' => 1, 'batch' => 'x'])->assertForbidden();
        $this->assertSame(0, Voucher::count());

        $this->actingAs($this->superAdmin())->post('/admin/billing/vouchers', ['count' => 5, 'months' => 1, 'batch' => 'shop-a'])->assertRedirect();
        $this->assertSame(5, Voucher::where('batch', 'shop-a')->count());
        $this->get('/admin/billing/vouchers/export?batch=shop-a')->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
    }

    public function test_resolve_review_transfer_extends_line(): void
    {
        $line = $this->makeLine(User::factory()->create(), attrs: ['expires_at' => null]);
        $transfer = UsdtTransfer::query()->create(['txid' => 'tx-review', 'from_address' => 'TX', 'amount_micro' => 10_000_000, 'block_timestamp' => now(), 'status' => 'review', 'review_reason' => 'no_invoice']);

        $this->actingAs($this->superAdmin())->post('/admin/billing/payments/tx-review/resolve', ['line_id' => $line->id, 'months' => 1])->assertRedirect();

        $this->assertSame('resolved', $transfer->fresh()->status);
        $this->assertSame('active', $line->fresh()->status());
        $this->assertSame(['usdt', 'tx-review'], [LineExtension::first()->source, LineExtension::first()->reference]);

        // Already resolved: refused, no second credit.
        $this->post('/admin/billing/payments/tx-review/resolve', ['line_id' => $line->id, 'months' => 1])->assertSessionHasErrors();
        $this->assertSame(1, LineExtension::count());
    }

    public function test_raising_max_receivers_attaches_waiting_devices(): void
    {
        $customer = User::factory()->create();
        $line = $this->makeLine($customer, attrs: ['max_receivers' => 1]);
        $this->makeReceiver($customer, 'a');
        $this->makeReceiver($customer, 'b');
        $this->assertCount(1, $line->activeReceivers());

        $this->actingAs($this->superAdmin())->put("/admin/lines/{$line->id}/max-receivers", ['max_receivers' => 2])->assertRedirect();

        $this->assertCount(2, $line->fresh()->activeReceivers());
    }

    public function test_customer_suspend_and_delete(): void
    {
        $customer = User::factory()->create();
        $line = $this->makeLine($customer);
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post("/admin/customers/{$customer->id}/suspend")->assertRedirect();
        $this->assertSame('suspended', $line->fresh()->status());
        $this->post("/admin/customers/{$customer->id}/unsuspend")->assertRedirect();
        $this->assertSame('active', $line->fresh()->status());

        $this->delete("/admin/customers/{$admin->id}")->assertSessionHasErrors();
        $this->delete("/admin/customers/{$customer->id}")->assertRedirect();
        $this->assertNull(User::find($customer->id));
        $this->assertSame(0, Line::count());
    }

    public function test_settings_page_saves_simping_keys(): void
    {
        $this->actingAs($this->superAdmin())->put('/admin/settings', [
            'price_usdt_per_month' => '10.5', 'usdt_address' => 'TVqTEPUPiTxhzaSnD9xXEvarUQooLibkXM', 'trongrid_api_key' => 'k',
            'default_max_receivers' => 4, 'offline_minutes' => 20, 'battery_alert_percent' => 10, 'reminder_days' => 2,
            'invoice_minutes' => 45, 'trial_days' => 0, 'latest_app_version' => '1.1.0', 'apk_url' => 'https://s.bexaplus.com/a.apk', 'vapid_contact' => 'ops@example.com',
        ])->assertRedirect();

        $this->assertSame(10_500_000, (int) Settings::get('price_micro_per_month'));
        $this->assertSame(4, (int) Settings::get('default_max_receivers'));
        $this->assertSame('k', Settings::get('trongrid_api_key'));
        $this->assertNotSame('k', \App\Models\Setting::where('key', 'trongrid_api_key')->first()->getRawOriginal('value'));

        $this->actingAs($this->viewer())->put('/admin/settings', ['offline_minutes' => 5])->assertForbidden();
    }

    public function test_no_admin_response_contains_ciphertext(): void
    {
        $customer = User::factory()->create();
        [$sender, $token] = $this->makeSender($customer);
        $line = $this->makeLine($customer, $sender);
        $device = $this->makeReceiver($customer);
        $event = LineEvent::query()->create(['line_id' => $line->id, 'client_event_id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'sms', 'received_at' => now()]);
        EventEnvelope::query()->create(['line_event_id' => $event->id, 'receiver_device_id' => $device->id, 'ciphertext' => 'CIPHERMARKER123', 'push_status' => 'sent', 'pushed_at' => now()]);
        app(\Modules\Billing\Services\VoucherService::class)->generate(1, 1, 'b', $customer);

        $admin = $this->superAdmin();
        $params = ['user' => $customer->id, 'line' => $line->id];
        $crawled = 0;
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with((string) $route->getName(), 'admin.')) {
                continue;
            }
            $uri = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]] ?? 1, $route->uri());
            foreach (['', '?status=active', '?q='.urlencode($customer->email)] as $qs) {
                $res = $this->actingAs($admin)->get('/'.$uri.$qs);
                $this->assertLessThan(500, $res->status(), "/{$uri}{$qs}");
                $this->assertStringNotContainsString('CIPHERMARKER123', $res->getContent(), "/{$uri}{$qs} leaked ciphertext");
                $crawled++;
            }
        }
        $this->assertGreaterThanOrEqual(8 * 3, $crawled);
    }

    public function test_line_page_lists_recent_push_deliveries_without_content(): void
    {
        $customer = User::factory()->create();
        $line = $this->makeLine($customer);
        $device = $this->makeReceiver($customer);
        $event = LineEvent::query()->create(['line_id' => $line->id, 'client_event_id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'sms', 'received_at' => now()]);
        EventEnvelope::query()->create(['line_event_id' => $event->id, 'receiver_device_id' => $device->id, 'ciphertext' => 'SECRETBOX', 'push_status' => 'failed', 'push_attempts' => 2, 'push_error' => 'BadJwtToken']);

        $res = $this->actingAs($this->superAdmin())->get("/admin/lines/{$line->id}")->assertOk();
        $d = $res->viewData('page')['props']['deliveries'];

        $this->assertCount(1, $d);
        $this->assertSame(['failed', 2, 'BadJwtToken', $device->name], [$d[0]['status'], $d[0]['attempts'], $d[0]['error'], $d[0]['receiver']]);
        $this->assertStringNotContainsString('SECRETBOX', $res->getContent());
    }

    public function test_dashboard_shows_counts_and_latency(): void
    {
        $customer = User::factory()->create();
        $line = $this->makeLine($customer);
        $device = $this->makeReceiver($customer);
        $event = LineEvent::query()->create(['line_id' => $line->id, 'client_event_id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'sms', 'received_at' => now()]);
        $env = EventEnvelope::query()->create(['line_event_id' => $event->id, 'receiver_device_id' => $device->id, 'ciphertext' => 'x', 'push_status' => 'sent']);
        $env->forceFill(['pushed_at' => $env->created_at->copy()->addSeconds(2)])->save();

        $props = $this->actingAs($this->superAdmin())->get('/admin')->assertOk()->viewData('page')['props'];
        $this->assertSame(1, $props['stats']['active_lines']);
        $this->assertSame(1, $props['stats']['events_24h']);
        $this->assertSame(2000, $props['stats']['push_latency_ms']);
        $this->assertSame(['/admin', '/admin/lines', '/admin/customers', '/admin/billing/vouchers', '/admin/billing/payments', '/admin/settings'], array_column($props['nav'], 'href'));
    }
    public function test_sidebar_color_is_saved_validated_and_shared(): void
    {
        $admin = $this->superAdmin();
        $base = ['default_max_receivers' => 3, 'offline_minutes' => 30, 'battery_alert_percent' => 15, 'reminder_days' => 3, 'invoice_minutes' => 60, 'trial_days' => 0];

        $props = $this->actingAs($admin)->get('/admin')->viewData('page')['props'];
        $this->assertSame('#0f172a', $props['theme']['sidebar']);

        $this->actingAs($admin)->put('/admin/settings', [...$base, 'sidebar_color' => '#1E3A8A'])->assertSessionHasNoErrors();
        $this->assertSame('#1e3a8a', Settings::get('sidebar_color'));
        $props = $this->actingAs($admin)->get('/admin')->viewData('page')['props'];
        $this->assertSame('#1e3a8a', $props['theme']['sidebar']);

        // Anything but a plain hex colour is refused, so nothing can be injected into the page style.
        foreach (['red', '#12345', 'url(x)', '#000;color:red'] as $bad) {
            $this->actingAs($admin)->put('/admin/settings', [...$base, 'sidebar_color' => $bad])->assertSessionHasErrors('sidebar_color');
        }
        $this->assertSame('#1e3a8a', Settings::get('sidebar_color'));
    }
}
