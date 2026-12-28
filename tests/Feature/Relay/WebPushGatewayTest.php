<?php

namespace Tests\Feature\Relay;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Services\PushPayload;
use Modules\Relay\Services\WebPushFactory;
use Tests\Support\FakeWebPush;
use Tests\Support\MakesLines;
use Tests\TestCase;

class WebPushGatewayTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private FakeWebPush $webPush;

    protected function setUp(): void
    {
        parent::setUp();
        $this->webPush = new FakeWebPush;
        $this->app->instance(WebPushFactory::class, new class($this->webPush) extends WebPushFactory
        {
            public function __construct(private FakeWebPush $fake) {}

            public function make(): FakeWebPush
            {
                return $this->fake;
            }
        });
    }

    /** @return array{0: \Modules\Lines\Models\Line, 1: string, 2: list<\Modules\Relay\Models\ReceiverDevice>} */
    private function lineWithReceivers(int $n): array
    {
        $user = User::factory()->create();
        [$sender, $token] = $this->makeSender($user);
        $line = $this->makeLine($user, $sender);
        $receivers = [];
        for ($i = 0; $i < $n; $i++) {
            $receivers[] = $this->makeReceiver($user, "r{$i}");
        }
        auth()->logout();

        return [$line, $token, $receivers];
    }

    private function upload($line, string $token, array $receivers)
    {
        return $this->withToken($token)->postJson("/api/sender/lines/{$line->id}/events", [
            'client_event_id' => (string) Str::uuid(),
            'type' => 'sms',
            'received_at' => now()->toIso8601String(),
            'key_set_version' => $line->keySetVersion(),
            'envelopes' => array_map(fn ($r) => ['receiver_id' => $r->id, 'ciphertext' => 'QUJD'], $receivers),
        ])->assertCreated();
    }

    public function test_container_binds_web_push_gateway(): void
    {
        $this->assertInstanceOf(\Modules\Relay\Services\WebPushGateway::class, app(PushGateway::class));
    }

    public function test_expired_subscription_nulls_endpoint_and_others_still_sent(): void
    {
        [$line, $token, [$a, $b]] = $this->lineWithReceivers(2);
        $this->webPush->statusFor[$a->push_endpoint] = 410;

        $this->upload($line, $token, [$a, $b]);

        $this->assertCount(2, $this->webPush->sent);
        $this->assertSame(['TTL' => 86400, 'urgency' => 'high'], $this->webPush->sent[0]['options']);
        $this->assertNull($a->fresh()->push_endpoint);
        $this->assertNotNull($a->fresh()->push_failed_at);
        $this->assertSame('failed', EventEnvelope::where('receiver_device_id', $a->id)->value('push_status'));
        $sentB = EventEnvelope::where('receiver_device_id', $b->id)->first();
        $this->assertSame('sent', $sentB->push_status);
        $this->assertNotNull($sentB->pushed_at);
    }

    public function test_device_without_endpoint_is_skipped(): void
    {
        [$line, $token, [$a]] = $this->lineWithReceivers(1);
        $a->forceFill(['push_endpoint' => null])->save();

        $this->upload($line, $token, [$a]);

        $this->assertSame([], $this->webPush->sent);
        $this->assertSame('skipped', EventEnvelope::value('push_status'));
    }

    public function test_retry_command_resends_failed_under_5_attempts_only(): void
    {
        [$line, $token, [$a]] = $this->lineWithReceivers(1);
        $this->webPush->statusFor[$a->push_endpoint] = 500;
        $this->upload($line, $token, [$a]);
        $env = EventEnvelope::first();
        $this->assertSame(['failed', 1], [$env->push_status, $env->push_attempts]);

        $this->webPush->statusFor = [];
        $this->artisan('simping:retry-pushes')->assertSuccessful();
        $this->assertSame(['sent', 2], [$env->fresh()->push_status, $env->fresh()->push_attempts]);

        // 5 attempts used: left alone. Too old: left alone.
        $env->refresh();
        $env->forceFill(['push_status' => 'failed', 'push_attempts' => 5])->save();
        $this->artisan('simping:retry-pushes')->assertSuccessful();
        $this->assertSame(5, $env->fresh()->push_attempts);

        $env->forceFill(['push_attempts' => 1, 'created_at' => now()->subMinutes(11)])->save();
        $this->artisan('simping:retry-pushes')->assertSuccessful();
        $this->assertSame('failed', $env->fresh()->push_status);
        $this->assertCount(2, $this->webPush->sent);
    }

    private function confirmShown(EventEnvelope $env, ?string $receipt = null)
    {
        return $this->postJson("/api/push/shown/{$env->id}", ['receipt' => $receipt ?? PushPayload::receipt($env->id)]);
    }

    public function test_push_never_confirmed_by_the_phone_is_sent_again_twice_at_most(): void
    {
        [$line, $token, [$a]] = $this->lineWithReceivers(1);
        $this->upload($line, $token, [$a]);
        $first = EventEnvelope::first();
        $this->assertSame(PushPayload::receipt($first->id), json_decode($this->webPush->sent[0]['payload'], true)['r']);
        $this->confirmShown($first)->assertNoContent();
        $this->assertNotNull($first->fresh()->shown_at);

        $this->upload($line, $token, [$a]);
        $lost = EventEnvelope::latest('id')->first();
        $this->artisan('simping:retry-pushes');
        $this->assertCount(2, $this->webPush->sent, 'the phone gets 2 minutes to confirm');

        for ($i = 0; $i < 4; $i++) {
            $this->travel(3)->minutes();
            $this->artisan('simping:retry-pushes');
        }
        $this->assertSame(3, $lost->fresh()->push_attempts);
        $this->assertCount(4, $this->webPush->sent);
        $this->assertSame(32, strlen($this->webPush->sent[3]['options']['topic']));
        $this->assertSame(1, $first->fresh()->push_attempts, 'a confirmed one is never repeated');
    }

    public function test_no_repeat_for_read_messages_or_devices_that_never_confirm(): void
    {
        [$line, $token, [$a]] = $this->lineWithReceivers(1);
        $this->upload($line, $token, [$a]);
        $this->travel(3)->minutes();
        $this->artisan('simping:retry-pushes');
        $this->assertCount(1, $this->webPush->sent);

        $a->forceFill(['last_shown_at' => now()])->save();
        EventEnvelope::query()->update(['delivered_at' => now()]);
        $this->artisan('simping:retry-pushes');
        $this->assertCount(1, $this->webPush->sent);
    }

    public function test_shown_report_needs_the_receipt_of_that_envelope(): void
    {
        [$line, $token, [$a]] = $this->lineWithReceivers(1);
        $this->upload($line, $token, [$a]);
        $env = EventEnvelope::first();

        $this->confirmShown($env, 'wrong')->assertForbidden();
        $this->confirmShown($env, PushPayload::receipt($env->id + 1))->assertForbidden();
        $this->postJson("/api/push/shown/{$env->id}", ['receipt' => ['x']])->assertForbidden();
        $this->assertNull($env->fresh()->shown_at);
    }

    public function test_alert_payload_reaches_every_receiver_of_the_line(): void
    {
        [$line, , [$a, $b]] = $this->lineWithReceivers(2);
        app(PushGateway::class)->sendAlert($line, 'offline', ['ar' => 'غير متصل', 'en' => 'Offline']);

        $this->assertSame([$a->push_endpoint, $b->push_endpoint], array_column($this->webPush->sent, 'endpoint'));
        $this->assertSame(['v' => 1, 'kind' => 'alert', 'line_id' => $line->id, 'code' => 'offline', 'text' => ['ar' => 'غير متصل', 'en' => 'Offline']], json_decode($this->webPush->sent[0]['payload'], true));
    }

    public function test_test_push_endpoint_sends_to_that_device_only(): void
    {
        $user = User::factory()->create();
        $mine = $this->makeReceiver($user);
        $this->makeReceiver($user, 'other');

        $this->actingAs($user)->postJson("/app/api/devices/{$mine->id}/test-push")->assertAccepted()->assertJson(['sent' => true]);
        $this->assertSame([$mine->push_endpoint], array_column($this->webPush->sent, 'endpoint'));
        $this->assertSame('test', json_decode($this->webPush->sent[0]['payload'], true)['code']);

        $this->actingAs(User::factory()->create())->postJson("/app/api/devices/{$mine->id}/test-push")->assertForbidden();
    }

    public function test_vapid_command_refuses_to_overwrite_without_force(): void
    {
        if (! @openssl_pkey_new(["curve_name" => "prime256v1", "private_key_type" => OPENSSL_KEYTYPE_EC])) {
            $this->markTestSkipped("OpenSSL cannot create EC keys here (on XAMPP set OPENSSL_CONF to its openssl.cnf).");
        }
        $this->artisan('simping:vapid')->assertSuccessful();
        $public = Settings::get('vapid_public');
        $this->assertNotEmpty($public);
        $this->assertNotEmpty(Settings::get('vapid_private'));
        $this->assertSame($public, $this->get('/login')->viewData('page')['props']['vapidPublicKey']);

        $this->artisan('simping:vapid')->assertFailed();
        $this->assertSame($public, Settings::get('vapid_public'));

        $this->artisan('simping:vapid --force')->assertSuccessful();
        $this->assertNotSame($public, Settings::get('vapid_public'));
    }
}
