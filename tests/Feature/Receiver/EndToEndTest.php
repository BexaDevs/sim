<?php

namespace Tests\Feature\Receiver;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Relay\Services\WebPushFactory;
use Tests\Support\FakeWebPush;
use Tests\Support\MakesLines;
use Tests\TestCase;

/**
 * Guards the contract between the server (Plan 1) and the receiver app (Plan 2):
 * what the sender seals to a receiver's public key reaches that receiver's push
 * service as a payload its private key opens — the same thing the service worker does.
 */
class EndToEndTest extends TestCase
{
    use MakesLines;
    use RefreshDatabase;

    public function test_sealed_sms_reaches_the_receiver_push_and_opens_with_its_key(): void
    {
        $webPush = new FakeWebPush;
        $this->app->instance(WebPushFactory::class, new class($webPush) extends WebPushFactory
        {
            public function __construct(private FakeWebPush $fake) {}

            public function make(): FakeWebPush
            {
                return $this->fake;
            }
        });
        $fixture = json_decode(file_get_contents(base_path('tests/Fixtures/sealed_box.json')), true);

        // Customer: an iPhone registers with the app's public key.
        $user = User::factory()->create();
        [$sender, $token] = $this->makeSender($user);
        $line = $this->makeLine($user, $sender);
        $deviceId = $this->actingAs($user)->postJson('/app/api/devices', [...$this->devicePayload('iPhone'), 'public_key' => $fixture['public_key']])
            ->assertCreated()->json('device_id');
        auth()->logout();

        // Sender phone: fetch the line's receiver keys, seal the SMS to each, upload.
        $keys = $this->withToken($token)->getJson("/api/sender/lines/{$line->id}/keys")->assertOk()->json();
        $this->assertSame([['id' => $deviceId, 'public_key' => $fixture['public_key']]], $keys['receivers']);
        $plain = json_encode(['v' => 1, 'from' => 'Garanti', 'body' => 'Şifre 482913'], JSON_UNESCAPED_UNICODE);
        $this->withToken($token)->postJson("/api/sender/lines/{$line->id}/events", [
            'client_event_id' => (string) Str::uuid(),
            'type' => 'sms',
            'received_at' => now()->toIso8601String(),
            'key_set_version' => $keys['key_set_version'],
            'envelopes' => array_map(fn ($r) => [
                'receiver_id' => $r['id'],
                'ciphertext' => base64_encode(sodium_crypto_box_seal($plain, base64_decode($r['public_key']))),
            ], $keys['receivers']),
        ])->assertCreated();

        // Push service: one payload, which the receiver's private key opens to the SMS.
        $this->assertCount(1, $webPush->sent);
        $payload = json_decode($webPush->sent[0]['payload'], true);
        $this->assertSame(['sms', $line->id], [$payload['kind'], $payload['line_id']]);
        $keypair = sodium_crypto_box_keypair_from_secretkey_and_publickey(base64_decode($fixture['private_key']), base64_decode($fixture['public_key']));
        $this->assertSame($plain, sodium_crypto_box_seal_open(base64_decode($payload['c']), $keypair));
    }
}
