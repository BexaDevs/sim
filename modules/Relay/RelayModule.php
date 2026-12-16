<?php

namespace Modules\Relay;

use App\Support\Modules\Module;
use Illuminate\Console\Scheduling\Schedule;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\SimSync;
use Modules\Relay\Console\GenerateVapidKeys;
use Modules\Relay\Console\PurgeData;
use Modules\Relay\Console\RetryPushes;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Services\ReceiverAttachment;
use Modules\Relay\Services\WebPushGateway;

/** Receiver devices, encrypted event envelopes and Web Push delivery. No admin nav: it never shows content. */
class RelayModule extends Module
{
    public string $id = 'relay';

    public array $label = ['ar' => 'التوصيل', 'en' => 'Relay'];

    public int $order = 90;

    public array $commands = [GenerateVapidKeys::class, RetryPushes::class, PurgeData::class];

    public function boot(): void
    {
        app()->bindIf(PushGateway::class, WebPushGateway::class, shared: true);

        // Every new line picks up the customer's existing receivers (up to the line's limit).
        SimSync::onLineCreated('relay.attach', fn (Line $line) => app(ReceiverAttachment::class)->attachUserDevicesToLine($line));
    }

    public function schedule(Schedule $schedule): void
    {
        $schedule->command('simping:retry-pushes')->everyMinute()->withoutOverlapping(5);
        $schedule->command('simping:purge')->hourly()->withoutOverlapping(60);
    }
}
