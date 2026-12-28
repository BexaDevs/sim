<?php

namespace Modules\Relay\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Services\PushPayload;

/**
 * POST /api/push/shown/{id}: the service worker says the notification was displayed. No session is needed (it may
 * have ended while the phone was locked): the receipt from inside the encrypted push is the proof.
 */
class PushShownController
{
    public function __invoke(Request $request, int $id): Response
    {
        $receipt = $request->input('receipt');
        abort_unless(is_string($receipt) && hash_equals(PushPayload::receipt($id), $receipt), 403);

        $envelope = EventEnvelope::query()->with('receiver')->find($id);
        if ($envelope && $envelope->shown_at === null) {
            $envelope->forceFill(['shown_at' => now()])->save();
            $envelope->receiver?->forceFill(['last_shown_at' => now()])->save();
        }

        return response()->noContent();
    }
}
