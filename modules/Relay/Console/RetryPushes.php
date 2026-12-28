<?php

namespace Modules\Relay\Console;

use Illuminate\Console\Command;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\EventEnvelope;

/**
 * Every minute, for messages not yet read:
 *  - pushes that failed (fewer than 5 tries, last 10 minutes);
 *  - pushes Apple/Google accepted but the phone never confirmed showing within 2 minutes (at most 2 repeats,
 *    last 30 minutes, only for devices known to send confirmations). The notification tag prevents duplicates.
 */
class RetryPushes extends Command
{
    protected $signature = 'simping:retry-pushes';

    protected $description = 'Retry failed Web Push deliveries';

    public function handle(PushGateway $push): int
    {
        $envelopes = EventEnvelope::query()->with(['receiver', 'event'])
            ->where(fn ($w) => $w
                ->where(fn ($q) => $q->where('push_status', 'failed')->where('push_attempts', '<', 5)
                    ->where('created_at', '>=', now()->subMinutes(10)))
                ->orWhere(fn ($q) => $q->where('push_status', 'sent')->where('push_attempts', '<', 3)->whereNull('shown_at')
                    ->where('pushed_at', '<=', now()->subMinutes(2))->where('created_at', '>=', now()->subMinutes(30))
                    ->whereHas('receiver', fn ($r) => $r->whereNotNull('last_shown_at'))))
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
