<?php

namespace Modules\Lines\Services;

use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\SenderDevice;

/** Keeps a sender's lines in step with the SIMs it reports: one line per subscription_id. */
class SimSync
{
    /** @var array<string, callable(Line): void> run for every newly created line, keyed so re-boots never duplicate */
    private static array $onCreated = [];

    public static function onLineCreated(string $key, callable $callback): void
    {
        self::$onCreated[$key] = $callback;
    }

    /**
     * @param  list<array{subscription_id:int, slot_index:int, carrier?:string|null}>  $sims
     * @return Collection<int, Line> the device's lines, attached ones first by slot
     */
    public function sync(SenderDevice $device, array $sims): Collection
    {
        $created = [];

        DB::transaction(function () use ($device, $sims, &$created) {
            $present = [];
            foreach ($sims as $sim) {
                $present[] = (int) $sim['subscription_id'];
                $line = Line::query()->firstOrNew(['sender_device_id' => $device->id, 'subscription_id' => (int) $sim['subscription_id']]);
                $isNew = ! $line->exists;
                $line->fill([
                    'user_id' => $device->user_id,
                    'slot_index' => (int) $sim['slot_index'],
                    'carrier' => $sim['carrier'] ?? null,
                    'detached_at' => null,
                ]);
                if ($isNew) {
                    $line->label = 'SIM '.((int) $sim['slot_index'] + 1);
                    $trialDays = (int) Settings::get('trial_days', 0);
                    $line->expires_at = $trialDays > 0 ? now()->addDays($trialDays) : null;
                }
                $line->save();
                if ($isNew) {
                    $created[] = $line;
                }
            }

            Line::query()->where('sender_device_id', $device->id)
                ->whereNotIn('subscription_id', $present)
                ->whereNull('detached_at')
                ->update(['detached_at' => now()]);
        });

        foreach ($created as $line) {
            foreach (self::$onCreated as $callback) {
                $callback($line);
            }
        }

        return $device->lines()->with('sender')->orderByRaw('detached_at is not null')->orderBy('slot_index')->get();
    }
}
