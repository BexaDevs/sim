<?php

namespace Modules\Lines\Services;

use App\Support\Localization;
use App\Support\Settings;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\SenderDevice;
use Modules\Relay\Contracts\PushGateway;

/**
 * Turns sender health into plain alerts for the line's receivers. Each alert fires once per episode:
 * the line's *_alerted_at column is set when it fires and cleared when the condition recovers.
 */
class HealthAlerts
{
    public function __construct(private PushGateway $push) {}

    /** Called on every heartbeat, after last_status was stored. */
    public function evaluate(SenderDevice $device): void
    {
        $status = $device->last_status ?? [];
        $present = array_map('intval', $status['sims_present'] ?? []);
        $batteryLow = isset($status['battery']) && $status['battery'] < (int) Settings::get('battery_alert_percent', 15) && empty($status['charging']);

        foreach ($device->lines()->get() as $line) {
            $line->offline_alerted_at = null;
            $this->episode($line, 'battery_alerted_at', $batteryLow, 'battery', ['battery' => $status['battery'] ?? 0]);
            $this->episode($line, 'permission_alerted_at', ($status['sms_permission'] ?? true) === false, 'permission');
            $this->episode($line, 'sim_alerted_at', ! in_array($line->subscription_id, $present, true), 'sim');
            $line->save();
        }
    }

    public function alert(Line $line, string $code, array $vars = []): void
    {
        $this->push->sendAlert($line, $code, self::text($code, ['line' => $line->label, ...$vars]));
    }

    /** @return array<string, string> the alert text in every supported language */
    public static function text(string $code, array $vars = []): array
    {
        $text = [];
        foreach (array_keys(Localization::LANGUAGES) as $locale) {
            $text[$locale] = __("alert.{$code}", $vars, $locale);
        }

        return $text;
    }

    private function episode(Line $line, string $column, bool $bad, string $code, array $vars = []): void
    {
        if ($bad && $line->{$column} === null) {
            $line->{$column} = now();
            $this->alert($line, $code, $vars);
        } elseif (! $bad) {
            $line->{$column} = null;
        }
    }
}
