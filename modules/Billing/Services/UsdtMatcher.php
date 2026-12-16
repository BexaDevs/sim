<?php

namespace Modules\Billing\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Lines\Models\Line;
use Illuminate\Support\Facades\DB;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Billing\Models\UsdtTransfer;

/** Credits a transfer to the invoice with the same exact amount, or parks it for staff review. */
class UsdtMatcher
{
    public function __construct(private Extender $extender) {}

    /** @param array{txid:string, from:string, amount_micro:int, block_timestamp_ms:int} $transfer */
    public function process(array $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            if (UsdtTransfer::query()->whereKey($transfer['txid'])->lockForUpdate()->exists()) {
                return;
            }
            $at = Carbon::createFromTimestampMs($transfer['block_timestamp_ms']);

            $base = fn () => UsdtInvoice::query()->where('amount_micro', $transfer['amount_micro'])->where('status', '!=', 'paid');
            $invoice = $base()->where('created_at', '<=', $at)->where('expires_at', '>=', $at)->lockForUpdate()->orderBy('id')->first();
            $late = $invoice ? null : $base()->where('expires_at', '<', $at)->orderByDesc('id')->first();

            UsdtTransfer::query()->create([
                'txid' => $transfer['txid'],
                'from_address' => $transfer['from'],
                'amount_micro' => $transfer['amount_micro'],
                'block_timestamp' => $at,
                'invoice_id' => ($invoice ?? $late)?->id,
                'status' => $invoice ? 'matched' : 'review',
                'review_reason' => $invoice ? null : ($late ? 'late' : 'no_invoice'),
            ]);

            if ($invoice) {
                $invoice->forceFill(['status' => 'paid', 'paid_at' => $at, 'txid' => $transfer['txid']])->save();
                $this->extender->extend($invoice->line, $invoice->months, 'usdt', $transfer['txid']);
            }
        });
    }

    /** Staff decision for a transfer in review: credit it to a line. A transfer is credited at most once. */
    public function resolve(UsdtTransfer $transfer, Line $line, int $months, User $admin): void
    {
        DB::transaction(function () use ($transfer, $line, $months, $admin) {
            $locked = UsdtTransfer::query()->whereKey($transfer->txid)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'review') {
                throw ValidationException::withMessages(['transfer' => __('admin.already_resolved')]);
            }
            $locked->forceFill(['status' => 'resolved', 'resolved_by' => $admin->id])->save();
            $this->extender->extend($line, $months, 'usdt', $locked->txid, 'resolved by staff', $admin);
        });
    }
}
