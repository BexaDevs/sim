<?php

namespace Modules\Billing\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Billing\Models\LineExtension;
use Modules\Lines\Models\Line;

/** The only place a line's expires_at moves forward. Paid time stacks on unexpired time. */
class Extender
{
    public function extend(Line $line, int $months, string $source, ?string $reference = null, ?string $note = null, ?User $admin = null): LineExtension
    {
        return $this->apply($line, fn (Carbon $from) => $from->addMonthsNoOverflow($months), ['months' => $months], $source, $reference, $note, $admin);
    }

    public function extendDays(Line $line, int $days, string $source, ?string $reference = null, ?string $note = null, ?User $admin = null): LineExtension
    {
        return $this->apply($line, fn (Carbon $from) => $from->addDays($days), ['days' => $days], $source, $reference, $note, $admin);
    }

    private function apply(Line $line, callable $add, array $amount, string $source, ?string $reference, ?string $note, ?User $admin): LineExtension
    {
        return DB::transaction(function () use ($line, $add, $amount, $source, $reference, $note, $admin) {
            $fresh = Line::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            $before = $fresh->expires_at;
            $from = $before && $before->isFuture() ? $before->copy() : now();
            $after = $add(Carbon::instance($from));

            $fresh->forceFill(['expires_at' => $after, 'expiry_reminded_at' => null])->save();
            $line->setRawAttributes($fresh->getAttributes(), true);

            return LineExtension::query()->create([
                ...$amount,
                'line_id' => $fresh->id,
                'source' => $source,
                'reference' => $reference,
                'note' => $note,
                'admin_id' => $admin?->id,
                'expires_before' => $before,
                'expires_after' => $after,
            ]);
        });
    }
}
