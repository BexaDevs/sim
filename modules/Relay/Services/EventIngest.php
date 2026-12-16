<?php

namespace Modules\Relay\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Lines\Models\Line;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Exceptions\KeySetMismatch;
use Modules\Relay\Exceptions\LineInactive;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;

/** Stores an uploaded encrypted event and pushes its envelopes. Idempotent on client_event_id. */
class EventIngest
{
    public function __construct(private PushGateway $push) {}

    /**
     * @param  array{client_event_id:string, type:string, received_at:string, key_set_version:string, envelopes:list<array{receiver_id:int, ciphertext:string}>}  $data
     * @return array{event: LineEvent, created: bool}
     */
    public function ingest(Line $line, array $data): array
    {
        if (! $line->isActive()) {
            throw new LineInactive($line->status());
        }

        if ($existing = $this->find($line, $data['client_event_id'])) {
            return ['event' => $existing, 'created' => false];
        }

        $receiverIds = $line->activeReceivers()->pluck('id')->sort()->values()->all();
        $sentIds = collect($data['envelopes'])->pluck('receiver_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        if ($data['key_set_version'] !== $line->keySetVersion() || $sentIds !== $receiverIds) {
            throw new KeySetMismatch;
        }

        try {
            [$event, $envelopes] = DB::transaction(function () use ($line, $data) {
                $event = LineEvent::query()->create([
                    'line_id' => $line->id,
                    'client_event_id' => $data['client_event_id'],
                    'type' => $data['type'],
                    // Eloquent would store the wall-clock time and drop the offset: convert to UTC first.
                    'received_at' => Carbon::parse($data['received_at'])->utc(),
                ]);
                $envelopes = collect($data['envelopes'])->map(fn ($e) => EventEnvelope::query()->create([
                    'line_event_id' => $event->id,
                    'receiver_device_id' => (int) $e['receiver_id'],
                    'ciphertext' => $e['ciphertext'],
                ]));

                return [$event, $envelopes];
            });
        } catch (QueryException $e) {
            // A concurrent retry of the same upload won the unique (line_id, client_event_id) race.
            if ($existing = $this->find($line, $data['client_event_id'])) {
                return ['event' => $existing, 'created' => false];
            }
            throw $e;
        }

        // After commit, in this request: cPanel has no queue worker. Failures stay 'failed' for simping:retry-pushes.
        try {
            $this->push->sendEnvelopes($envelopes);
        } catch (\Throwable $e) {
            report($e);
        }

        return ['event' => $event, 'created' => true];
    }

    private function find(Line $line, string $clientEventId): ?LineEvent
    {
        return LineEvent::query()->where('line_id', $line->id)->where('client_event_id', $clientEventId)->first();
    }
}
