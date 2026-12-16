<?php

namespace Modules\Billing\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Services\VoucherService;
use Modules\Lines\Models\Line;

/** POST /app/api/vouchers/redeem */
class VoucherRedeemController
{
    public function __invoke(Request $request, VoucherService $vouchers): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:32'], 'line_id' => ['required', 'integer']]);
        $line = Line::query()->find($data['line_id']) ?? throw ValidationException::withMessages(['line_id' => 'not_your_line']);

        $line = $vouchers->redeem($data['code'], $line, $request->user());

        return response()->json(['line' => $line->load('sender')->toDTO()]);
    }
}
