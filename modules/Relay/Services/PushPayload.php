<?php

namespace Modules\Relay\Services;

use Modules\Lines\Models\Line;
use Modules\Relay\Models\EventEnvelope;

/** Builds the JSON the service worker receives. Web Push caps payloads near 4 KB, so large ones are fetched instead. */
final class PushPayload
{
    public const MAX_BYTES = 3000;

    public static function forEnvelope(EventEnvelope $envelope): string
    {
        $base = ['v' => 1, 'kind' => 'sms', 'envelope_id' => $envelope->id, 'line_id' => $envelope->event->line_id, 'r' => self::receipt($envelope->id)];
        $inline = self::encode([...$base, 'c' => $envelope->ciphertext]);

        return strlen($inline) <= self::MAX_BYTES ? $inline : self::encode([...$base, 'fetch' => true]);
    }

    /** Proves a "notification shown" report came from the device this envelope was pushed to. */
    public static function receipt(int $envelopeId): string
    {
        return substr(hash_hmac('sha256', "push-shown|{$envelopeId}", (string) config('app.key')), 0, 32);
    }

    /** @param array<string, string> $text per-language status text (never message content) */
    public static function forAlert(?Line $line, string $code, array $text): string
    {
        return self::encode(['v' => 1, 'kind' => 'alert', 'line_id' => $line?->id, 'code' => $code, 'text' => $text]);
    }

    private static function encode(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
