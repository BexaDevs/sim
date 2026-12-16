<?php

namespace Modules\Lines\Models;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One SIM on a sender device. Subscription state lives on the line (expires_at / suspended_at). */
class Line extends Model
{
    protected $fillable = [
        'user_id', 'sender_device_id', 'subscription_id', 'slot_index', 'carrier', 'label',
        'expires_at', 'suspended_at', 'max_receivers', 'detached_at',
        'offline_alerted_at', 'battery_alerted_at', 'permission_alerted_at', 'sim_alerted_at', 'expiry_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime', 'suspended_at' => 'datetime', 'detached_at' => 'datetime',
            'offline_alerted_at' => 'datetime', 'battery_alerted_at' => 'datetime', 'permission_alerted_at' => 'datetime',
            'sim_alerted_at' => 'datetime', 'expiry_reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(SenderDevice::class, 'sender_device_id');
    }

    /** 'suspended' | 'active' | 'expired' */
    public function status(): string
    {
        if ($this->suspended_at) {
            return 'suspended';
        }

        return $this->expires_at && $this->expires_at->isFuture() ? 'active' : 'expired';
    }

    public function isActive(): bool
    {
        return $this->status() === 'active';
    }

    public function isOnline(): bool
    {
        $seen = $this->sender?->last_seen_at;

        return $seen !== null && $seen->gt(now()->subMinutes((int) Settings::get('offline_minutes', 30)));
    }

    /** Placeholder until receivers exist (Task 3 overrides). */
    public function keySetVersion(): string
    {
        return 'empty';
    }

    /** LineDTO from the API contract. */
    public function toDTO(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'slot_index' => $this->slot_index,
            'carrier' => $this->carrier,
            'status' => $this->status(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'online' => $this->isOnline(),
            'last_seen_at' => $this->sender?->last_seen_at?->toIso8601String(),
            'key_set_version' => $this->keySetVersion(),
        ];
    }
}
