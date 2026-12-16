<?php

namespace Tests\Feature\Relay;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lines\Models\Line;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;
use Modules\Relay\Models\ReceiverDevice;
use Tests\Support\FakePushGateway;
use Tests\Support\MakesLines;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private FakePushGateway $push;

    private User $user;

    private Line $line;

    private string $token;

    /** @var list<ReceiverDevice> */
    private array $receivers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->push = new FakePushGateway;
        $this->app->instance(PushGateway::class, $this->push);

        $this->user = User::factory()->create();
        [$sender, $this->token] = $this->makeSender($this->user);
        $this->line = $this->makeLine($this->user, $sender);
        $this->receivers = [$this->makeReceiver($this->user, 'a'), $this->makeReceiver($this->user, 'b')];
        auth()->logout();
    }

    private function body(array $overrides = []): array
    {
        return [
            'client_event_id' => (string) Str::uuid(),
            'type' => 'sms',
            'received_at' => now()->toIso8601String(),
            'key_set_version' => $this->line->keySetVersion(),
            'envelopes' => array_map(fn ($r) => ['receiver_id' => $r->id, 'ciphertext' => base64_encode("box-for-{$r->id}")], $this->receivers),
            ...$overrides,
        ];
    }

    private function upload(array $body)
    {
        return $this->withToken($this->token)->postJson("/api/sender/lines/{$this->line->id}/events", $body);
    }

    public function test_upload_stores_event_and_one_envelope_per_receiver_and_pushes(): void
    {
        $id = $this->upload($this->body())->assertCreated()->json('event_id');

        $this->assertSame(2, EventEnvelope::where('line_event_id', $id)->count());
        $this->assertCount(2, $this->push->envelopes);
    }

    public function test_duplicate_client_event_id_returns_200_same_event_no_second_push(): void
    {
        $body = $this->body();
        $first = $this->upload($body)->assertCreated()->json('event_id');
        $second = $this->upload($body)->assertOk()->json('event_id');

        $this->assertSame($first, $second);
        $this->assertSame(1, LineEvent::count());
        $this->assertCount(2, $this->push->envelopes);
    }

    public function test_inactive_line_returns_402_and_stores_nothing(): void
    {
        $this->line->update(['expires_at' => now()->subDay()]);
        $this->upload($this->body())->assertStatus(402)->assertJson(['status' => 'expired']);

        $this->line->update(['expires_at' => now()->addDay(), 'suspended_at' => now()]);
        $this->upload($this->body())->assertStatus(402)->assertJson(['status' => 'suspended']);

        $this->assertSame(0, LineEvent::count());
        $this->assertSame([], $this->push->envelopes);
    }

    public function test_stale_key_set_returns_409_with_current_receivers(): void
    {
        $res = $this->upload($this->body(['key_set_version' => 'deadbeefdeadbeef']))->assertStatus(409);

        $this->assertSame($this->line->keySetVersion(), $res->json('key_set_version'));
        $this->assertSame(array_map(fn ($r) => $r->id, $this->receivers), array_column($res->json('receivers'), 'id'));
        $this->assertSame(0, LineEvent::count());
    }

    public function test_envelope_for_unattached_device_returns_409(): void
    {
        $stranger = $this->makeReceiver(User::factory()->create(), 'x');
        auth()->logout();
        $body = $this->body();
        $body['envelopes'][1]['receiver_id'] = $stranger->id;

        $this->upload($body)->assertStatus(409);
        $this->assertSame(0, EventEnvelope::count());
    }

    public function test_receiver_fetches_only_own_envelopes_newest_first_and_acks(): void
    {
        $this->upload($this->body())->assertCreated();
        $this->travel(1)->seconds();
        $this->upload($this->body())->assertCreated();
        [$a, $b] = $this->receivers;

        $list = $this->actingAs($this->user)->getJson("/app/api/devices/{$a->id}/envelopes")->assertOk()->json('envelopes');
        $this->assertCount(2, $list);
        $this->assertGreaterThan($list[1]['id'], $list[0]['id']);
        $this->assertSame(base64_encode("box-for-{$a->id}"), $list[0]['ciphertext']);
        $this->assertSame(['id', 'event_id', 'line_id', 'type', 'received_at', 'ciphertext'], array_keys($list[0]));

        $this->postJson("/app/api/devices/{$a->id}/ack", ['envelope_ids' => array_column($list, 'id')])->assertNoContent();
        $this->assertSame(2, EventEnvelope::where('receiver_device_id', $a->id)->whereNotNull('delivered_at')->count());
        $this->assertSame(0, EventEnvelope::where('receiver_device_id', $b->id)->whereNotNull('delivered_at')->count());

        // Acking someone else's envelope ids does nothing.
        $bIds = EventEnvelope::where('receiver_device_id', $b->id)->pluck('id')->all();
        $this->postJson("/app/api/devices/{$a->id}/ack", ['envelope_ids' => $bIds])->assertNoContent();
        $this->assertSame(0, EventEnvelope::where('receiver_device_id', $b->id)->whereNotNull('delivered_at')->count());

        $otherLine = $this->makeLine($this->user);
        $this->assertCount(0, $this->getJson("/app/api/devices/{$a->id}/envelopes?line={$otherLine->id}")->json("envelopes"));
        $this->assertCount(1, $this->getJson("/app/api/devices/{$a->id}/envelopes?line={$this->line->id}&before={$list[0]["id"]}")->json("envelopes"));

        $this->actingAs(User::factory()->create())->getJson("/app/api/devices/{$a->id}/envelopes")->assertForbidden();
    }

    public function test_ciphertext_is_stored_byte_for_byte(): void
    {
        $weird = base64_encode(random_bytes(2048));
        $body = $this->body();
        $body['envelopes'][0]['ciphertext'] = $weird;
        $id = $this->upload($body)->assertCreated()->json('event_id');

        $this->assertSame($weird, EventEnvelope::where('line_event_id', $id)->where('receiver_device_id', $this->receivers[0]->id)->value('ciphertext'));
    }

    public function test_rejects_oversized_ciphertext_and_bad_dates(): void
    {
        $body = $this->body();
        $body['envelopes'][0]['ciphertext'] = str_repeat('A', 16 * 1024 + 1);
        $this->upload($body)->assertUnprocessable();

        $this->upload($this->body(['received_at' => 'yesterday-ish']))->assertUnprocessable();
    }

    public function test_received_at_with_offset_is_stored_as_utc(): void
    {
        $id = $this->upload($this->body(['received_at' => '2026-12-17T13:00:00+03:00']))->assertCreated()->json('event_id');
        $this->assertSame('2026-12-17T10:00:00+00:00', LineEvent::findOrFail($id)->received_at->toIso8601String());
    }

    public function test_received_at_accepts_kotlin_instant_precision(): void
    {
        foreach (['2026-12-17T10:00:00.123456789Z', '2026-12-17T10:00:00.123456Z', '2026-12-17T10:00:00Z', '2026-12-17T10:00:00.5+03:00'] as $ts) {
            $this->upload($this->body(['received_at' => $ts]))->assertCreated();
        }
        $this->upload($this->body(['received_at' => '17/12/2026 10:00']))->assertUnprocessable();
    }
}
