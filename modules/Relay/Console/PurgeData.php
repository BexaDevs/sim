<?php

namespace Modules\Relay\Console;

use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Lines\Models\PairingCode;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;

/** Hourly retention: the server keeps ciphertext only until it is delivered (or 7 days), metadata 30 days. */
class PurgeData extends Command
{
    protected $signature = 'simping:purge';

    protected $description = 'Delete delivered/old envelopes, old event metadata, pairing codes and stale invoices';

    private const BATCH = 1000;

    public function handle(): int
    {
        $counts = [
            'delivered envelopes' => $this->purge(EventEnvelope::query()->whereNotNull('delivered_at')),
            'undelivered envelopes' => $this->purge(EventEnvelope::query()->whereNull('delivered_at')->where('created_at', '<', now()->subDays((int) Settings::get('undelivered_days', 7)))),
            'events' => $this->purge(LineEvent::query()->where('created_at', '<', now()->subDays((int) Settings::get('event_meta_days', 30)))),
            'pairing codes' => $this->purge(PairingCode::query()->where('created_at', '<', now()->subDay())),
            'stale invoices' => $this->purge(UsdtInvoice::query()->whereIn('status', ['pending', 'expired'])->where('expires_at', '<', now()->subDays(30))),
        ];
        foreach ($counts as $what => $n) {
            $this->line("{$what}: {$n}");
        }

        return self::SUCCESS;
    }

    /** Deletes in id batches so one run never holds a long lock on shared hosting. */
    private function purge(Builder $query): int
    {
        $total = 0;
        $deadline = microtime(true) + 50;
        do {
            $ids = (clone $query)->orderBy('id')->limit(self::BATCH)->pluck('id');
            if ($ids->isEmpty()) {
                break;
            }
            $total += $query->getModel()->newQuery()->whereIn('id', $ids)->delete();
        } while ($ids->count() === self::BATCH && microtime(true) < $deadline);

        return $total;
    }
}
