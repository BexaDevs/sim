<?php

namespace Modules\Relay\Http\Controllers\Sender;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lines\Models\Line;

/** GET /api/sender/lines/{line}/keys — public keys the sender must encrypt each SMS to. */
class KeysController
{
    public function __invoke(Request $request, int $line): JsonResponse
    {
        $model = self::senderLine($request, $line);

        return response()->json(self::keySet($model));
    }

    public static function senderLine(Request $request, int $line): Line
    {
        return Line::query()->whereKey($line)->where('sender_device_id', $request->attributes->get('sender')->id)->firstOrFail();
    }

    /** @return array{key_set_version: string, receivers: list<array{id:int, public_key:string}>} */
    public static function keySet(Line $line): array
    {
        return [
            'key_set_version' => $line->keySetVersion(),
            'receivers' => $line->activeReceivers()->map(fn ($r) => ['id' => $r->id, 'public_key' => $r->public_key])->values()->all(),
        ];
    }
}
