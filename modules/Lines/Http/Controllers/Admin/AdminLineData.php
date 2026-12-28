<?php

namespace Modules\Lines\Http\Controllers\Admin;

use Modules\Lines\Models\Line;

/** Admin-facing line rows. Metadata only: never events or envelopes. */
final class AdminLineData
{
    public static function row(Line $line): array
    {
        return [
            ...$line->toDTO(),
            'user' => $line->relationLoaded('user') && $line->user ? ['id' => $line->user->id, 'name' => $line->user->name, 'email' => $line->user->loginName()] : null,
            'sender_name' => $line->sender?->name,
            'detached' => $line->detached_at !== null,
            'max_receivers' => $line->maxReceivers(),
        ];
    }
}
