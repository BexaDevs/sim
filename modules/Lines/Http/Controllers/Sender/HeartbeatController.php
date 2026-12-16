<?php

namespace Modules\Lines\Http\Controllers\Sender;

use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lines\Services\HealthAlerts;
use Modules\Lines\Services\SimSync;

/** POST /api/sender/heartbeat — every ~15 minutes from the Android sender. */
class HeartbeatController
{
    public function __invoke(Request $request, SimSync $sync, HealthAlerts $alerts): JsonResponse
    {
        $data = $request->validate([
            'app_version' => ['required', 'string', 'max:32'],
            'battery' => ['required', 'integer', 'min:0', 'max:100'],
            'charging' => ['required', 'boolean'],
            'network' => ['required', 'in:wifi,cellular,none'],
            'sms_permission' => ['required', 'boolean'],
            'sims_present' => ['present', 'array', 'max:8'],
            'sims_present.*' => ['integer'],
        ]);

        $device = $request->attributes->get('sender');
        $device->forceFill([
            'app_version' => $data['app_version'],
            'last_seen_at' => now(),
            'last_status' => [...$data, 'sims_present' => array_map('intval', $data['sims_present'])],
        ])->save();

        $sync->markPresent($device, array_map('intval', $data['sims_present']));
        $alerts->evaluate($device);

        $lines = $device->lines()->with('sender')->orderByRaw('detached_at is not null')->orderBy('slot_index')->get();

        return response()->json([
            'lines' => $lines->map->toDTO()->values(),
            'latest_app_version' => Settings::get('sender_latest_version'),
            'apk_url' => Settings::get('apk_url'),
        ]);
    }
}
