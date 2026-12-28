<?php

namespace Modules\Lines\Services;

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
     * Lines whose SIM is in $subscriptionIds are attached; the rest are marked detached. Creates nothing.
     *
     * @param  list<int>  $subscriptionIds
     */
    public function markPresent(SenderDevice $device, array $subscriptionIds): void
    {
        Line::query()->where('sender_device_id', $device->id)->whereIn('subscription_id', $subscriptionIds)
            ->whereNotNull('detached_at')->update(['detached_at' => null]);
        Line::query()->where('sender_device_id', $device->id)->whereNotIn('subscription_id', $subscriptionIds)
            ->whereNull('detached_at')->update(['detached_at' => now()]);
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
                // A number the admin added in advance is waiting for its phone: this SIM takes it, with its period.
                if ($isNew && $reserved = Line::query()->where('user_id', $device->user_id)->whereNull('sender_device_id')->orderBy('id')->lockForUpdate()->first()) {
                    $line = $reserved->fill(['sender_device_id' => $device->id, 'subscription_id' => (int) $sim['subscription_id']]);
                    $isNew = false;
                }
                $line->fill([
                    'user_id' => $device->user_id,
                    'slot_index' => (int) $sim['slot_index'],
                    'carrier' => $sim['carrier'] ?? null,
                    'detached_at' => null,
                ]);
                if ($isNew) {
                    $line->label = 'SIM '.((int) $sim['slot_index'] + 1);
                }
                $line->save();
                if ($isNew) {
                    $created[] = $line;
                }
            }

            $this->markPresent($device, $present);
        });

        foreach ($created as $line) {
            foreach (self::$onCreated as $callback) {
                $callback($line);
            }
        }

        return $device->lines()->with('sender')->orderByRaw('detached_at is not null')->orderBy('slot_index')->get();
    }
}
