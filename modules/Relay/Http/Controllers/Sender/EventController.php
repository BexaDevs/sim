<?php

namespace Modules\Relay\Http\Controllers\Sender;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Relay\Exceptions\KeySetMismatch;
use Modules\Relay\Exceptions\LineInactive;
use Modules\Relay\Services\EventIngest;

/** POST /api/sender/lines/{line}/events — one encrypted SMS, sealed once per receiver. */
class EventController
{
    public function __invoke(Request $request, int $line, EventIngest $ingest): JsonResponse
    {
        $model = KeysController::senderLine($request, $line);

        $data = $request->validate([
            'client_event_id' => ['required', 'uuid'],
            'type' => ['required', 'in:sms'],
            // ISO 8601 with a zone; any fraction length (Kotlin Instant prints up to nanoseconds).
            'received_at' => ['required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d{1,9})?(Z|[+-]\d{2}:\d{2})$/', 'date'],
            'key_set_version' => ['required', 'string', 'max:32'],
            'envelopes' => ['present', 'array', 'max:20'],
            'envelopes.*.receiver_id' => ['required', 'integer', 'distinct'],
            'envelopes.*.ciphertext' => ['required', 'string', 'max:16384'],
        ]);

        try {
            $result = $ingest->ingest($model, $data);
        } catch (LineInactive $e) {
            return response()->json(['status' => $e->status], 402);
        } catch (KeySetMismatch) {
            return response()->json(KeysController::keySet($model), 409);
        }

        return response()->json(['event_id' => $result['event']->id], $result['created'] ? 201 : 200);
    }
}
