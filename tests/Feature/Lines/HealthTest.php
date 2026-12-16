<?php

namespace Tests\Feature\Lines;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\SenderDevice;
use Modules\Relay\Contracts\PushGateway;
use Tests\Support\FakePushGateway;
use Tests\Support\MakesLines;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private FakePushGateway $push;

    private SenderDevice $sender;

    private string $token;

    private Line $line;

    protected function setUp(): void
    {
        parent::setUp();
        $this->push = new FakePushGateway;
        $this->app->instance(PushGateway::class, $this->push);
        $user = User::factory()->create();
        [$this->sender, $this->token] = $this->makeSender($user);
        $this->line = $this->makeLine($user, $this->sender, ['subscription_id' => 42, 'label' => 'Turkcell']);
    }

    private function beat(array $overrides = [])
    {
        return $this->withToken($this->token)->postJson('/api/sender/heartbeat', [
            'app_version' => '1.0.0', 'battery' => 80, 'charging' => false, 'network' => 'wifi',
            'sms_permission' => true, 'sims_present' => [42], ...$overrides,
        ]);
    }

    private function codes(): array
    {
        return array_column($this->push->alerts, 'code');
    }

    public function test_heartbeat_updates_last_seen_and_returns_lines(): void
    {
        $this->sender->forceFill(['last_seen_at' => now()->subHour()])->save();
        Settings::set('sender_latest_version', '1.2.0');
        Settings::set('apk_url', 'https://s.bexaplus.com/simping.apk');

        $res = $this->beat(['battery' => 55])->assertOk();

        $this->assertSame([$this->line->id], array_column($res->json('lines'), 'id'));
        $this->assertTrue($res->json('lines.0.online'));
        $this->assertSame('1.2.0', $res->json('latest_app_version'));
        $this->assertSame('https://s.bexaplus.com/simping.apk', $res->json('apk_url'));
        $this->assertTrue($this->sender->fresh()->last_seen_at->gt(now()->subMinute()));
        $this->assertSame(55, $this->sender->fresh()->last_status['battery']);
        $this->assertSame([], $this->push->alerts);
    }

    public function test_offline_alert_sent_once_until_sender_returns(): void
    {
        $this->sender->forceFill(['last_seen_at' => now()->subMinutes(31)])->save();
        $this->artisan('simping:check-senders')->assertSuccessful();
        $this->artisan('simping:check-senders')->assertSuccessful();
        $this->assertSame(['offline'], $this->codes());
        $this->assertStringContainsString('Turkcell', $this->push->alerts[0]['text']['ar']);
        $this->assertStringContainsString('Turkcell', $this->push->alerts[0]['text']['en']);

        $this->beat()->assertOk();
        $this->assertNull($this->line->fresh()->offline_alerted_at);

        $this->travel(31)->minutes();
        $this->artisan('simping:check-senders')->assertSuccessful();
        $this->assertSame(['offline', 'offline'], $this->codes());
    }

    public function test_low_battery_alert_once_and_not_when_charging(): void
    {
        $this->beat(['battery' => 10, 'charging' => true]);
        $this->assertSame([], $this->codes());

        $this->beat(['battery' => 10]);
        $this->beat(['battery' => 9]);
        $this->assertSame(['battery'], $this->codes());

        $this->beat(['battery' => 50]);
        $this->assertNull($this->line->fresh()->battery_alerted_at);
        $this->beat(['battery' => 14]);
        $this->assertSame(['battery', 'battery'], $this->codes());
    }

    public function test_sms_permission_lost_alert(): void
    {
        $this->beat(['sms_permission' => false]);
        $this->beat(['sms_permission' => false]);
        $this->assertSame(['permission'], $this->codes());
        $this->beat();
        $this->assertNull($this->line->fresh()->permission_alerted_at);
    }

    public function test_missing_sim_alert(): void
    {
        $this->beat(['sims_present' => []]);
        $this->beat(['sims_present' => []]);
        $this->assertSame(['sim'], $this->codes());
        $this->assertNotNull($this->line->fresh()->detached_at);

        $this->beat();
        $this->assertNull($this->line->fresh()->sim_alerted_at);
        $this->assertNull($this->line->fresh()->detached_at);
    }

    public function test_expiry_reminder_once(): void
    {
        $this->line->update(['expires_at' => now()->addDays(2)]);
        $later = $this->makeLine($this->line->user, $this->sender, ['expires_at' => now()->addDays(10)]);
        $expired = $this->makeLine($this->line->user, $this->sender, ['expires_at' => now()->subDay()]);

        $this->artisan('simping:remind-expiring')->assertSuccessful();
        $this->artisan('simping:remind-expiring')->assertSuccessful();

        $this->assertSame([['line_id' => $this->line->id, 'code' => 'expiry']], array_map(fn ($a) => ['line_id' => $a['line_id'], 'code' => $a['code']], $this->push->alerts));
    }

    public function test_revoked_sender_gets_no_offline_alert(): void
    {
        $this->sender->forceFill(['last_seen_at' => now()->subHours(2), 'revoked_at' => now()])->save();
        $this->artisan('simping:check-senders')->assertSuccessful();
        $this->assertSame([], $this->codes());
    }
}
