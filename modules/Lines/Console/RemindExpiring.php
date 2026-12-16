<?php

namespace Modules\Lines\Console;

use App\Support\Settings;
use Illuminate\Console\Command;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\HealthAlerts;

/** Hourly: one reminder per line before its subscription ends (cleared again when it is extended). */
class RemindExpiring extends Command
{
    protected $signature = 'simping:remind-expiring';

    protected $description = 'Remind receivers that a line subscription ends soon';

    public function handle(HealthAlerts $alerts): int
    {
        $lines = Line::query()->whereNull('expiry_reminded_at')->whereNull('suspended_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays((int) Settings::get('reminder_days', 3)))
            ->limit(500)->get();

        foreach ($lines as $line) {
            $line->forceFill(['expiry_reminded_at' => now()])->save();
            $alerts->alert($line, 'expiry', ['date' => $line->expires_at->format('Y-m-d')]);
        }
        $this->line("Expiry reminders: {$lines->count()}");

        return self::SUCCESS;
    }
}
