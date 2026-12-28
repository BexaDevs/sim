<?php

namespace Tests\Unit\Relay;

use Illuminate\Support\Carbon;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;
use Modules\Relay\Services\PushPayload;
use Tests\TestCase;

class PushPayloadTest extends TestCase
{
    private function envelope(string $ciphertext): EventEnvelope
    {
        $event = new LineEvent(['line_id' => 7, 'type' => 'sms']);
        $event->id = 3;
        $event->received_at = Carbon::parse('2026-12-17T10:00:00Z');
        $env = new EventEnvelope(['line_event_id' => 3, 'ciphertext' => $ciphertext]);
        $env->id = 11;
        $env->setRelation('event', $event);

        return $env;
    }

    public function test_small_ciphertext_is_inlined(): void
    {
        $json = json_decode(PushPayload::forEnvelope($this->envelope('QUJD')), true);
        $this->assertSame(['v' => 1, 'kind' => 'sms', 'envelope_id' => 11, 'line_id' => 7, 'r' => PushPayload::receipt(11), 'c' => 'QUJD'], $json);
    }

    public function test_payload_over_3000_bytes_switches_to_fetch(): void
    {
        $payload = PushPayload::forEnvelope($this->envelope(str_repeat('A', 3000)));
        $this->assertSame(['v' => 1, 'kind' => 'sms', 'envelope_id' => 11, 'line_id' => 7, 'r' => PushPayload::receipt(11), 'fetch' => true], json_decode($payload, true));

        $edge = str_repeat('A', 3000 - strlen(PushPayload::forEnvelope($this->envelope(''))));
        $this->assertSame(3000, strlen(PushPayload::forEnvelope($this->envelope($edge))));
        $this->assertArrayHasKey('c', json_decode(PushPayload::forEnvelope($this->envelope($edge)), true));
    }
}
