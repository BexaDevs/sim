<?php

namespace Modules\Billing\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Models\Voucher;
use Modules\Lines\Models\Line;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherService
{
    public function __construct(private Extender $extender) {}

    /** @return Collection<int, Voucher> */
    public function generate(int $count, int $months, string $batch, User $admin): Collection
    {
        return DB::transaction(function () use ($count, $months, $batch, $admin) {
            $made = collect();
            while ($made->count() < $count) {
                $code = self::randomCode();
                if (Voucher::query()->where('code', $code)->exists()) {
                    continue;
                }
                $made->push(Voucher::query()->create(['code' => $code, 'months' => $months, 'batch' => $batch, 'created_by' => $admin->id]));
            }

            return $made;
        });
    }

    public function redeem(string $code, Line $line, User $user): Line
    {
        if ($line->user_id !== $user->id) {
            throw ValidationException::withMessages(['line_id' => 'not_your_line']);
        }

        return DB::transaction(function () use ($code, $line, $user) {
            $voucher = Voucher::query()->where('code', Voucher::normalize($code))->lockForUpdate()->first();
            if (! $voucher || $voucher->redeemed_at) {
                throw ValidationException::withMessages(['code' => 'invalid_or_used']);
            }
            $voucher->forceFill(['redeemed_by' => $user->id, 'line_id' => $line->id, 'redeemed_at' => now()])->save();
            $this->extender->extend($line, $voucher->months, 'voucher', $voucher->code);

            return $line->refresh();
        });
    }

    public function exportCsv(string $batch): StreamedResponse
    {
        return response()->streamDownload(function () use ($batch) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['code', 'months', 'batch', 'redeemed_at'], escape: '');
            Voucher::query()->where('batch', $batch)->orderBy('id')->each(function (Voucher $v) use ($out) {
                fputcsv($out, [Voucher::format($v->code), $v->months, $v->batch, $v->redeemed_at?->toDateTimeString()], escape: '');
            });
            fclose($out);
        }, "vouchers-{$batch}.csv", ['Content-Type' => 'text/csv']);
    }

    private static function randomCode(): string
    {
        $code = '';
        for ($i = 0; $i < 12; $i++) {
            $code .= Voucher::ALPHABET[random_int(0, strlen(Voucher::ALPHABET) - 1)];
        }

        return $code;
    }
}
