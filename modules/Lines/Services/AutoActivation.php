<?php

namespace Modules\Lines\Services;

use App\Support\Settings;
use Modules\Lines\Models\Line;

/** A newly linked line starts with the default period (admin setting default_months, 0 = the admin activates by hand). */
class AutoActivation
{
    public const DEFAULT_MONTHS = 12;

    public function __construct(private Extender $extender) {}

    public function activate(Line $line): void
    {
        $months = (int) Settings::get('default_months', self::DEFAULT_MONTHS);
        if ($months <= 0) {
            return;
        }
        // A suspended or expired customer must not get a fresh period by linking the phone again.
        $blocked = Line::query()->where('user_id', $line->user_id)->whereKeyNot($line->id)
            ->where(fn ($q) => $q->whereNotNull('suspended_at')->orWhere('expires_at', '<=', now()))->exists();
        if (! $blocked) {
            $this->extender->extend($line, $months, 'auto');
        }
    }
}
