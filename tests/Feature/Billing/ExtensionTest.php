<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Billing\Models\LineExtension;
use Modules\Billing\Services\Extender;
use Tests\Support\MakesLines;
use Tests\TestCase;

class ExtensionTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    public function test_extend_from_now_when_expired_and_from_expiry_when_active(): void
    {
        Carbon::setTestNow('2026-01-31 12:00:00');
        $user = User::factory()->create();
        $expired = $this->makeLine($user, attrs: ['expires_at' => now()->subDays(5)]);
        $active = $this->makeLine($user, attrs: ['expires_at' => now()->addDays(10)]);
        $never = $this->makeLine($user, attrs: ['expires_at' => null]);

        app(Extender::class)->extend($expired, 1, 'manual');
        app(Extender::class)->extend($active, 2, 'manual');
        app(Extender::class)->extend($never, 1, 'manual');

        $this->assertSame('2026-02-28 12:00:00', $expired->fresh()->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-04-10 12:00:00', $active->fresh()->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('active', $never->fresh()->status());
    }

    public function test_extension_logged_with_source_and_admin(): void
    {
        $admin = User::factory()->create();
        $line = $this->makeLine(User::factory()->create(), attrs: ['expires_at' => now()->addDay(), 'expiry_reminded_at' => now()]);
        $before = $line->expires_at->toDateTimeString();

        $ext = app(Extender::class)->extend($line, 3, 'manual', 'cash', 'paid in shop', $admin);

        $row = LineExtension::findOrFail($ext->id);
        $this->assertSame([3, 'manual', 'cash', 'paid in shop', $admin->id], [$row->months, $row->source, $row->reference, $row->note, $row->admin_id]);
        $this->assertSame($before, $row->expires_before->toDateTimeString());
        $this->assertSame($line->fresh()->expires_at->toDateTimeString(), $row->expires_after->toDateTimeString());
        $this->assertNull($line->fresh()->expiry_reminded_at);
    }

    public function test_extend_days_logs_trial(): void
    {
        $line = $this->makeLine(User::factory()->create(), attrs: ['expires_at' => null]);
        app(Extender::class)->extendDays($line, 3, 'trial');
        $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, $line->fresh()->expires_at->timestamp, 5);
        $this->assertSame(['trial', 3], [LineExtension::first()->source, LineExtension::first()->days]);
    }
}
