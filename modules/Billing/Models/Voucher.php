<?php

namespace Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Lines\Models\Line;

/** Prepaid code worth N months on one line. Stored as 12 chars, shown as XXXX-XXXX-XXXX. */
class Voucher extends Model
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = ['code', 'months', 'batch', 'created_by', 'redeemed_by', 'line_id', 'redeemed_at'];

    protected function casts(): array
    {
        return ['redeemed_at' => 'datetime', 'months' => 'integer'];
    }

    public static function format(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    public static function normalize(string $typed): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', $typed));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }
}
