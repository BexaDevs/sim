<?php

namespace Modules\Billing\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Read-only TronGrid access: incoming, confirmed USDT (TRC20) transfers to the shop wallet. No keys to spend. */
class TronGridClient
{
    public const USDT_CONTRACT = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';

    private const BASE = 'https://api.trongrid.io';

    /** @return list<array{txid:string, from:string, amount_micro:int, block_timestamp_ms:int}> oldest first */
    public function incoming(string $address, int $sinceMs): array
    {
        $query = [
            'only_to' => 'true',
            'only_confirmed' => 'true',
            'contract_address' => self::USDT_CONTRACT,
            'min_timestamp' => (string) $sinceMs,
            'limit' => '200',
            'order_by' => 'block_timestamp,asc',
        ];
        $items = [];

        for ($page = 0; $page < 10; $page++) {
            $res = Http::withHeaders(array_filter(['TRON-PRO-API-KEY' => Settings::get('trongrid_api_key')]))
                ->timeout(20)->acceptJson()
                ->get(self::BASE."/v1/accounts/{$address}/transactions/trc20", $query);
            if (! $res->successful() || $res->json('success') === false) {
                throw new RuntimeException('TronGrid error: HTTP '.$res->status());
            }

            foreach ($res->json('data') ?? [] as $row) {
                if (($row['token_info']['address'] ?? null) !== self::USDT_CONTRACT
                    || ($row['type'] ?? 'Transfer') !== 'Transfer'
                    || ($row['to'] ?? null) !== $address
                    || ! ctype_digit((string) ($row['value'] ?? ''))) {
                    continue;
                }
                $items[] = [
                    'txid' => (string) $row['transaction_id'],
                    'from' => (string) ($row['from'] ?? ''),
                    'amount_micro' => (int) $row['value'],
                    'block_timestamp_ms' => (int) $row['block_timestamp'],
                ];
            }

            $fingerprint = $res->json('meta.fingerprint');
            if (! $fingerprint) {
                break;
            }
            $query['fingerprint'] = $fingerprint;
        }

        usort($items, fn ($a, $b) => $a['block_timestamp_ms'] <=> $b['block_timestamp_ms']);

        return $items;
    }
}
