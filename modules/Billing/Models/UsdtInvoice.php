<?php

namespace Modules\Billing\Models;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Lines\Models\Line;

/** A request to pay an exact, unique USDT amount to the shop wallet; the amount itself identifies the payer. */
class UsdtInvoice extends Model
{
    protected $fillable = ['user_id', 'line_id', 'months', 'amount_micro', 'status', 'expires_at', 'paid_at', 'txid'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime', 'amount_micro' => 'integer', 'months' => 'integer'];
    }

    public static function formatMicro(int $micro): string
    {
        return sprintf('%d.%06d', intdiv($micro, 1_000_000), $micro % 1_000_000);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** InvoiceDTO from the API contract. */
    public function toDTO(): array
    {
        return [
            'id' => $this->id,
            'line_id' => $this->line_id,
            'months' => $this->months,
            'address' => Settings::get('usdt_address'),
            'amount' => self::formatMicro($this->amount_micro),
            'status' => $this->status,
            'expires_at' => $this->expires_at->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
