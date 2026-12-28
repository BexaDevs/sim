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
        return response()->json(PairingCode::issueFor($request->user()), 201);
    }
}
