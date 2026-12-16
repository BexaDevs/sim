<?php

namespace Modules\Lines\Http\Controllers\Sender;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lines\Http\Requests\SimsRule;
use Modules\Lines\Services\SimSync;

/** PUT /api/sender/sims — the sender reports its current SIMs (e.g. after a SIM swap). */
class SimsController
{
    public function __invoke(Request $request, SimSync $sync): JsonResponse
    {
        $data = $request->validate(SimsRule::rules());
        $lines = $sync->sync($request->attributes->get('sender'), $data['sims']);

        return response()->json(['lines' => $lines->map->toDTO()->values()]);
    }
}
