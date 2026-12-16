<?php

namespace Modules\Relay\Contracts;

use Illuminate\Support\Collection;
use Modules\Lines\Models\Line;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\ReceiverDevice;

interface PushGateway
{
    /**
     * Push each envelope to its receiver. Updates push_status / push_attempts / push_error / pushed_at.
     *
     * @param  Collection<int, EventEnvelope>  $envelopes
     */
    public function sendEnvelopes(Collection $envelopes): void;

    /**
     * Plain (unencrypted) service alert to every receiver of the line: no message content, only status text.
     *
     * @param  array<string, string>  $text  per-language text, e.g. ['ar' => '…', 'en' => '…']
     */
    public function sendAlert(Line $line, string $code, array $text): void;

    /** One raw payload to one device (the receiver page's "test notification" button). True when the push service accepted it. */
    public function sendToDevice(ReceiverDevice $device, string $payload): bool;
}
