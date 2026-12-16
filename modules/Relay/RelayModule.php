<?php

namespace Modules\Relay;

use App\Support\Modules\Module;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\SimSync;
use Modules\Relay\Services\ReceiverAttachment;

/** Receiver devices, encrypted event envelopes and Web Push delivery. No admin nav: it never shows content. */
class RelayModule extends Module
{
    public string $id = 'relay';

    public array $label = ['ar' => 'التوصيل', 'en' => 'Relay'];

    public int $order = 90;

    public function boot(): void
    {
        // Every new line picks up the customer's existing receivers (up to the line's limit).
        SimSync::onLineCreated('relay.attach', fn (Line $line) => app(ReceiverAttachment::class)->attachUserDevicesToLine($line));
    }
}
