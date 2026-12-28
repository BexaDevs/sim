<?php

namespace Modules\Relay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Lines\Models\Line;

/** A browser (PWA) that receives pushes. Holds the X25519 public key the sender encrypts to. */
class ReceiverDevice extends Model
{
    protected $fillable = ['user_id', 'name', 'public_key', 'push_endpoint', 'push_p256dh', 'push_auth', 'push_failed_at', 'user_agent', 'last_seen_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['push_failed_at' => 'datetime', 'last_seen_at' => 'datetime', 'revoked_at' => 'datetime', 'last_shown_at' => 'datetime'];
    }

    public function lines(): BelongsToMany
    {
        return $this->belongsToMany(Line::class, 'line_receiver')->withPivot('created_at');
    }

    /** {endpoint, keys:{p256dh, auth}} or null when push is not available for this device. */
    public function pushSubscription(): ?array
    {
        if (! $this->push_endpoint) {
            return null;
        }

        return ['endpoint' => $this->push_endpoint, 'keys' => ['p256dh' => $this->push_p256dh, 'auth' => $this->push_auth]];
    }

    /** @param array{endpoint:string, keys:array{p256dh:string, auth:string}} $push */
    public function fillPush(array $push): void
    {
        $this->push_endpoint = $push['endpoint'];
        $this->push_p256dh = $push['keys']['p256dh'];
        $this->push_auth = $push['keys']['auth'];
        $this->push_failed_at = null;
    }
}
