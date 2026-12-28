<?php

namespace Modules\Relay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The event sealed for one receiver device. The server stores and forwards the ciphertext untouched. */
class EventEnvelope extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['line_event_id', 'receiver_device_id', 'ciphertext', 'push_status', 'push_attempts', 'push_error', 'pushed_at', 'delivered_at'];

    protected $attributes = ['push_status' => 'pending', 'push_attempts' => 0];

    protected function casts(): array
    {
        return ['pushed_at' => 'datetime', 'delivered_at' => 'datetime', 'shown_at' => 'datetime', 'push_attempts' => 'integer'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(LineEvent::class, 'line_event_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(ReceiverDevice::class, 'receiver_device_id');
    }

    /** EnvelopeDTO from the API contract. */
    public function toDTO(): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->line_event_id,
            'line_id' => $this->event->line_id,
            'type' => $this->event->type,
            'received_at' => $this->event->received_at->toIso8601String(),
            'ciphertext' => $this->ciphertext,
        ];
    }
}
