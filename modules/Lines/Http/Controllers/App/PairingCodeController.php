<?php

namespace Modules\Lines\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lines\Models\PairingCode;

/** POST /app/api/pairing-codes — a one-time code (shown as QR) to link a new sender. */
class PairingCodeController
{
    public function store(Request $request): JsonResponse
    {
        $code = PairingCode::query()->create([
            'user_id' => $request->user()->id,
            'code' => PairingCode::generateCode(),
            'expires_at' => now()->addMinutes(10),
        ]);

        return response()->json(['code' => $code->code, 'expires_at' => $code->expires_at->toIso8601String()], 201);
    }
}
