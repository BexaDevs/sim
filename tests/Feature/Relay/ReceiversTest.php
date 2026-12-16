<?php

namespace Tests\Feature\Relay;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lines\Services\SimSync;
use Tests\Support\MakesLines;
use Tests\TestCase;

class ReceiversTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    public function test_register_device_attaches_to_lines_with_capacity_and_reports_full_ones(): void
    {
        $user = User::factory()->create();
        $line = $this->makeLine($user, attrs: ['max_receivers' => 1]);
        $this->makeReceiver($user);

        $res = $this->actingAs($user)->postJson('/app/api/devices', $this->devicePayload('second'))->assertCreated();

        $this->assertSame([], $res->json('attached_line_ids'));
        $this->assertSame([$line->id], $res->json('full_line_ids'));
        $this->assertCount(1, $line->fresh()->activeReceivers());
    }

    public function test_default_max_receivers_comes_from_settings(): void
    {
        $user = User::factory()->create();
        $line = $this->makeLine($user);
        $this->assertSame(3, $line->maxReceivers());
        Settings::set('default_max_receivers', 5);
        $this->assertSame(5, $line->fresh()->maxReceivers());
    }

    public function test_public_key_must_be_32_bytes_base64(): void
    {
        $payload = $this->devicePayload();
        $payload['public_key'] = base64_encode(random_bytes(31));
        $this->actingAs(User::factory()->create())->postJson('/app/api/devices', $payload)->assertUnprocessable()->assertJsonValidationErrors('public_key');
    }

    public function test_keys_endpoint_returns_active_receivers_and_version(): void
    {
        $user = User::factory()->create();
        [$sender, $token] = $this->makeSender($user);
        $line = $this->makeLine($user, $sender);
        $a = $this->makeReceiver($user, 'a');
        $b = $this->makeReceiver($user, 'b');

        $res = $this->withToken($token)->getJson("/api/sender/lines/{$line->id}/keys")->assertOk();
        $this->assertSame([$a->id, $b->id], array_column($res->json('receivers'), 'id'));
        $this->assertSame($a->public_key, $res->json('receivers.0.public_key'));
        $before = $res->json('key_set_version');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $before);

        $this->actingAs($user)->deleteJson("/app/api/devices/{$b->id}")->assertNoContent();
        $after = $this->withToken($token)->getJson("/api/sender/lines/{$line->id}/keys")->json('key_set_version');
        $this->assertNotSame($before, $after);
    }

    public function test_keys_endpoint_404_for_other_senders_line(): void
    {
        $user = User::factory()->create();
        [, $token] = $this->makeSender($user);
        $otherLine = $this->makeLine(User::factory()->create());
        $this->withToken($token)->getJson("/api/sender/lines/{$otherLine->id}/keys")->assertNotFound();
    }

    public function test_device_routes_reject_other_users_device(): void
    {
        $owner = User::factory()->create();
        $device = $this->makeReceiver($owner);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->deleteJson("/app/api/devices/{$device->id}")->assertForbidden();
        $this->actingAs($intruder)->putJson("/app/api/devices/{$device->id}/push", ['push' => $this->devicePayload()['push']])->assertForbidden();
    }

    public function test_new_line_auto_attaches_existing_devices(): void
    {
        $user = User::factory()->create();
        [$sender] = $this->makeSender($user);
        $device = $this->makeReceiver($user);

        $lines = app(SimSync::class)->sync($sender, [['subscription_id' => 7, 'slot_index' => 0, 'carrier' => null]]);

        $this->assertSame([$device->id], $lines->first()->activeReceivers()->pluck('id')->all());
        $this->assertSame('empty', $this->makeLine(User::factory()->create())->keySetVersion());
    }
}
