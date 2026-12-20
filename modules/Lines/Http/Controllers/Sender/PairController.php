<?php

namespace Modules\Lines\Http\Controllers\Sender;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lines\Http\Requests\SimsRule;
use Modules\Lines\Models\PairingCode;
use Modules\Lines\Models\SenderDevice;
use Modules\Lines\Services\SimSync;

/** POST /api/sender/pair — trades a one-time code for a sender token. */
class PairController
{
    public function __invoke(Request $request, SimSync $sync): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'device_name' => ['required', 'string', 'max:100'],
            'app_version' => ['required', 'string', 'max:32'],
            ...SimsRule::rules(),
        ]);

        [$device, $token] = DB::transaction(function () use ($data) {
            $code = PairingCode::query()->where('code', strtoupper(trim($data['code'])))->lockForUpdate()->first();
            if (! $code || ! $code->isUsable()) {
                throw ValidationException::withMessages(['code' => 'invalid_or_expired']);
            }
            $code->update(['used_at' => now()]);

            $device = SenderDevice::query()->create([
                'user_id' => $code->user_id,
                'name' => $data['device_name'],
                'app_version' => $data['app_version'],
                'token_hash' => SenderDevice::hashToken(bin2hex(random_bytes(16))),
                'last_seen_at' => now(),
            ]);

            return [$device, $device->issueToken()];
        });

        $lines = $sync->sync($device, $data['sims']);

        return response()->json(['token' => $token, 'account' => ['email' => $device->user->email], 'lines' => $lines->map->toDTO()->values()], 201);
    }
}
