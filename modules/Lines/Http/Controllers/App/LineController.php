<?php

namespace Modules\Lines\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lines\Models\Line;

/** GET /app/api/lines — the signed-in customer's lines. */
class LineController
{
    public function index(Request $request): JsonResponse
    {
        $lines = Line::query()->with('sender')->where('user_id', $request->user()->id)
            ->orderByRaw('detached_at is not null')->orderBy('id')->get();

        return response()->json(['lines' => $lines->map->toDTO()->values()]);
    }
}
