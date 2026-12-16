<?php

namespace Modules\Billing\Console;

use App\Support\Settings;
use Illuminate\Console\Command;
use Modules\Billing\Services\InvoiceService;
use Modules\Billing\Services\TronGridClient;
use Modules\Billing\Services\UsdtMatcher;

/** Every minute: read new USDT transfers to the wallet, credit matching invoices, expire stale ones. */
class WatchUsdt extends Command
{
    protected $signature = 'simping:watch-usdt';

    protected $description = 'Match incoming USDT TRC20 payments to invoices';

    public function handle(TronGridClient $tron, UsdtMatcher $matcher, InvoiceService $invoices): int
    {
        $address = Settings::get('usdt_address');
        if ($address) {
            $cursor = (int) (Settings::get('usdt_cursor_ms') ?: now()->subHour()->getTimestampMs());
            $max = $cursor;
            foreach ($tron->incoming($address, $cursor) as $transfer) {
                $matcher->process($transfer);
                $max = max($max, $transfer['block_timestamp_ms']);
            }
            if ($max !== $cursor || ! Settings::get('usdt_cursor_ms')) {
                Settings::set('usdt_cursor_ms', $max);
            }
        }

        // After matching, so a payment that landed just before the deadline is still credited.
        $expired = $invoices->expireOld();
        $this->line("Expired invoices: {$expired}");

        return self::SUCCESS;
    }
}
