<?php

namespace Modules\Relay\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\ReceiverDevice;

/** The receiver page pulls its envelopes (inbox / missed pushes) and acknowledges them. */
class EnvelopeController
{
    public function index(Request $request, ReceiverDevice $device): JsonResponse
    {
        DeviceController::authorizeOwner($request, $device);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1'], 'line' => ['nullable', 'integer']]);

        $envelopes = EventEnvelope::query()->with('event')
            ->where('receiver_device_id', $device->id)
            ->when($data['before'] ?? null, fn ($q, $before) => $q->where('id', '<', $before))
            ->when($data['line'] ?? null, fn ($q, $line) => $q->whereHas('event', fn ($e) => $e->where('line_id', $line)))
            ->orderByDesc('id')->limit(50)->get();

        $device->forceFill(['last_seen_at' => now()])->save();

        return response()->json(['envelopes' => $envelopes->map->toDTO()->values()]);
    }

    public function ack(Request $request, ReceiverDevice $device): Response
    {
        DeviceController::authorizeOwner($request, $device);
        $data = $request->validate(['envelope_ids' => ['required', 'array', 'max:200'], 'envelope_ids.*' => ['integer']]);

        EventEnvelope::query()->where('receiver_device_id', $device->id)
            ->whereIn('id', $data['envelope_ids'])->whereNull('delivered_at')
            ->update(['delivered_at' => now()]);

        return response()->noContent();
    }
}
