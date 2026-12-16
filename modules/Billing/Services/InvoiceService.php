<?php

namespace Modules\Billing\Services;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Lines\Models\Line;

class InvoiceService
{
    public function create(Line $line, int $months, User $user): UsdtInvoice
    {
        $price = (int) Settings::get('price_micro_per_month', 0);
        if (! Settings::get('usdt_address') || $price <= 0) {
            throw ValidationException::withMessages(['months' => 'usdt_not_configured']);
        }

        for ($try = 0; $try < 20; $try++) {
            // The last 4 cents-digits (n × 0.0001 USDT) make the amount unique among pending invoices.
            $amount = $price * $months + random_int(1, 9999) * 100;
            try {
                $invoice = DB::transaction(function () use ($line, $months, $user, $amount) {
                    if (UsdtInvoice::query()->where('status', 'pending')->where('amount_micro', $amount)->lockForUpdate()->exists()) {
                        return null;
                    }

                    return UsdtInvoice::query()->create([
                        'user_id' => $user->id,
                        'line_id' => $line->id,
                        'months' => $months,
                        'amount_micro' => $amount,
                        'status' => 'pending',
                        'expires_at' => now()->addMinutes((int) Settings::get('invoice_minutes', 60)),
                    ]);
                });
            } catch (QueryException) {
                $invoice = null;
            }
            if ($invoice) {
                return $invoice;
            }
        }

        throw ValidationException::withMessages(['months' => 'try_again']);
    }

    /** Marks pending invoices past their deadline as expired. */
    public function expireOld(): int
    {
        return UsdtInvoice::query()->where('status', 'pending')->where('expires_at', '<', now())->update(['status' => 'expired', 'updated_at' => now()]);
    }
}
