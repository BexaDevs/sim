<?php

namespace Modules\Lines\Console;

use App\Support\Settings;
use Illuminate\Console\Command;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\HealthAlerts;

/** Every minute: alert receivers once when a line's sender phone stops sending heartbeats. */
class CheckSenders extends Command
{
    protected $signature = 'simping:check-senders';

    protected $description = 'Send an offline alert for lines whose sender stopped reporting';

    public function handle(HealthAlerts $alerts): int
    {
        $minutes = (int) Settings::get('offline_minutes', 30);

        $lines = Line::query()->whereNull('offline_alerted_at')->whereNull('detached_at')
            ->whereHas('sender', fn ($q) => $q->whereNull('revoked_at')->where('last_seen_at', '<', now()->subMinutes($minutes)))
            ->limit(500)->get();

        foreach ($lines as $line) {
            $line->forceFill(['offline_alerted_at' => now()])->save();
            $alerts->alert($line, 'offline', ['minutes' => $minutes]);
        }
        $this->line("Offline alerts: {$lines->count()}");

        return self::SUCCESS;
    }
}
