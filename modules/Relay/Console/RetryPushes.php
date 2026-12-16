<?php

namespace Modules\Relay\Console;

use Illuminate\Console\Command;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\EventEnvelope;

/** Every minute: re-push envelopes whose push failed recently (fewer than 5 tries, last 10 minutes, not yet read). */
class RetryPushes extends Command
{
    protected $signature = 'simping:retry-pushes';

    protected $description = 'Retry failed Web Push deliveries';

    public function handle(PushGateway $push): int
    {
        $envelopes = EventEnvelope::query()->with(['receiver', 'event'])
            ->where('push_status', 'failed')
            ->where('push_attempts', '<', 5)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->whereNull('delivered_at')
            ->whereHas('receiver', fn ($q) => $q->whereNotNull('push_endpoint')->whereNull('revoked_at'))
            ->orderBy('id')->limit(500)->get();

        if ($envelopes->isNotEmpty()) {
            $push->sendEnvelopes($envelopes);
        }
        $this->line("Retried {$envelopes->count()} push(es).");

        return self::SUCCESS;
    }
}
