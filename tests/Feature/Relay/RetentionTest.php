<?php

namespace Tests\Feature\Relay;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\PairingCode;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;
use Modules\Relay\Models\ReceiverDevice;
use Tests\Support\MakesLines;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private Line $line;

    private ReceiverDevice $device;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->line = $this->makeLine($user);
        $this->device = $this->makeReceiver($user);
    }

    private function envelope(int $ageDays, bool $delivered = false): EventEnvelope
    {
        $event = LineEvent::query()->create(['line_id' => $this->line->id, 'client_event_id' => (string) Str::uuid(), 'type' => 'sms', 'received_at' => now()]);
        $event->forceFill(['created_at' => now()->subDays($ageDays)])->save();
        $env = EventEnvelope::query()->create(['line_event_id' => $event->id, 'receiver_device_id' => $this->device->id, 'ciphertext' => 'x']);
        $env->forceFill(['created_at' => now()->subDays($ageDays), 'delivered_at' => $delivered ? now() : null])->save();

        return $env;
    }

    public function test_delivered_envelopes_are_deleted(): void
    {
        $delivered = $this->envelope(0, delivered: true);
        $waiting = $this->envelope(0);

        $this->artisan('simping:purge')->assertSuccessful();

        $this->assertNull(EventEnvelope::find($delivered->id));
        $this->assertNotNull(EventEnvelope::find($waiting->id));
    }

    public function test_undelivered_envelopes_deleted_after_7_days_not_before(): void
    {
        $six = $this->envelope(6);
        $eight = $this->envelope(8);

        $this->artisan('simping:purge')->assertSuccessful();

        $this->assertNotNull(EventEnvelope::find($six->id));
        $this->assertNull(EventEnvelope::find($eight->id));
    }

    public function test_event_metadata_deleted_after_30_days(): void
    {
        $recent = $this->envelope(29, delivered: true)->line_event_id;
        $old = $this->envelope(31, delivered: true)->line_event_id;

        $this->artisan('simping:purge')->assertSuccessful();

        $this->assertNotNull(LineEvent::find($recent));
        $this->assertNull(LineEvent::find($old));
    }

    public function test_old_pairing_codes_and_stale_invoices_are_deleted_paid_kept(): void
    {
        $old = PairingCode::query()->create(['user_id' => $this->line->user_id, 'code' => 'AAAAAAAA', 'expires_at' => now()->subDays(2)]);
        $old->forceFill(['created_at' => now()->subDays(2)])->save();
        $fresh = PairingCode::query()->create(['user_id' => $this->line->user_id, 'code' => 'BBBBBBBB', 'expires_at' => now()->addMinutes(5)]);

        $make = fn (string $status, int $ageDays) => tap(UsdtInvoice::query()->create(['user_id' => $this->line->user_id, 'line_id' => $this->line->id, 'months' => 1, 'amount_micro' => random_int(1, 9_999_999), 'status' => $status, 'expires_at' => now()->subDays($ageDays)]),
            fn ($i) => $i->forceFill(['created_at' => now()->subDays($ageDays)])->save());
        $staleExpired = $make('expired', 31);
        $stalePending = $make('pending', 31);
        $recentExpired = $make('expired', 5);
        $paid = $make('paid', 90);

        $this->artisan('simping:purge')->assertSuccessful();

        $this->assertNull(PairingCode::find($old->id));
        $this->assertNotNull(PairingCode::find($fresh->id));
        $this->assertNull(UsdtInvoice::find($staleExpired->id));
        $this->assertNull(UsdtInvoice::find($stalePending->id));
        $this->assertNotNull(UsdtInvoice::find($recentExpired->id));
        $this->assertNotNull(UsdtInvoice::find($paid->id));
    }

    public function test_purge_is_scheduled_hourly(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->filter(fn ($e) => str_contains($e->command ?? '', 'simping:purge'));
        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
