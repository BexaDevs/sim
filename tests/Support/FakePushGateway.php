<?php

namespace Tests\Support;

use Illuminate\Support\Collection;
use Modules\Lines\Models\Line;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\ReceiverDevice;

/** Records what would be pushed; marks envelopes sent like the real gateway does. */
class FakePushGateway implements PushGateway
{
    /** @var list<int> envelope ids */
    public array $envelopes = [];

    /** @var list<array{line_id:int, code:string, text:array}> */
    public array $alerts = [];

    public function sendEnvelopes(Collection $envelopes): void
    {
        foreach ($envelopes as $envelope) {
            $this->envelopes[] = $envelope->id;
            $envelope->forceFill(['push_status' => 'sent', 'push_attempts' => $envelope->push_attempts + 1, 'pushed_at' => now()])->save();
        }
    }

    public function sendAlert(Line $line, string $code, array $text): void
    {
        $this->alerts[] = ['line_id' => $line->id, 'code' => $code, 'text' => $text];
    }

    /** @var list<array{device_id:int, payload:string}> */
    public array $direct = [];

    public function sendToDevice(ReceiverDevice $device, string $payload): bool
    {
        $this->direct[] = ["device_id" => $device->id, "payload" => $payload];

        return true;
    }
}
