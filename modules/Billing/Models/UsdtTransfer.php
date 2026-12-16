<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Every incoming USDT transfer seen on the wallet, keyed by txid so nothing is ever credited twice. */
class UsdtTransfer extends Model
{
    protected $primaryKey = 'txid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['txid', 'from_address', 'amount_micro', 'block_timestamp', 'invoice_id', 'status', 'review_reason', 'resolved_by'];

    protected function casts(): array
    {
        return ['block_timestamp' => 'datetime', 'amount_micro' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(UsdtInvoice::class, 'invoice_id');
    }
}
