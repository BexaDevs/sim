<?php

namespace Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Lines\Models\Line;

/** Audit log: every change to a line's paid-until date, and who or what made it. */
class LineExtension extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['line_id', 'months', 'days', 'source', 'reference', 'note', 'admin_id', 'expires_before', 'expires_after'];

    protected function casts(): array
    {
        return ['expires_before' => 'datetime', 'expires_after' => 'datetime', 'months' => 'integer', 'days' => 'integer'];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
