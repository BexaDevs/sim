<?php

namespace Modules\Relay\Services;

use Illuminate\Support\Facades\DB;
use Modules\Lines\Models\Line;
use Modules\Relay\Models\ReceiverDevice;

/** Decides which lines a receiver gets messages for, honouring each line's receiver limit. */
class ReceiverAttachment
{
    /** @return array{attached: list<int>, full: list<int>} */
    public function attachToAllLines(ReceiverDevice $device): array
    {
        $attached = [];
        $full = [];

        $lines = Line::query()->where('user_id', $device->user_id)->orderBy('id')->get();
        foreach ($lines as $line) {
            $result = $this->attach($line, $device);
            if ($result === true) {
                $attached[] = $line->id;
            } elseif ($result === false) {
                $full[] = $line->id;
            }
        }

        return ['attached' => $attached, 'full' => $full];
    }

    /** Called when a line is created or its limit is raised: fill it with the owner's waiting devices. */
    public function attachUserDevicesToLine(Line $line): void
    {
        $devices = ReceiverDevice::query()->where('user_id', $line->user_id)->whereNull('revoked_at')->orderBy('id')->get();
        foreach ($devices as $device) {
            if ($this->attach($line, $device) === false) {
                break;
            }
        }
    }

    public function revoke(ReceiverDevice $device): void
    {
        DB::transaction(function () use ($device) {
            $device->forceFill(['revoked_at' => now(), 'push_endpoint' => null])->save();
            $device->lines()->detach();
        });
    }

    /** true = newly attached, null = already attached, false = line is full. */
    private function attach(Line $line, ReceiverDevice $device): ?bool
    {
        return DB::transaction(function () use ($line, $device) {
            Line::query()->whereKey($line->id)->lockForUpdate()->first();
            if ($line->receivers()->whereKey($device->id)->exists()) {
                return null;
            }
            if ($line->activeReceivers()->count() >= $line->maxReceivers()) {
                return false;
            }
            $line->receivers()->attach($device->id, ['created_at' => now()]);

            return true;
        });
    }
}
