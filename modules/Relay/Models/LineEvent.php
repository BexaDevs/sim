<?php

namespace Modules\Relay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Lines\Models\Line;

/** One incoming SMS (or, in phase 2, a call) on a line. Carries no content: that lives only in the envelopes, encrypted. */
class LineEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['line_id', 'client_event_id', 'type', 'received_at'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function envelopes(): HasMany
    {
        return $this->hasMany(EventEnvelope::class);
    }
}
