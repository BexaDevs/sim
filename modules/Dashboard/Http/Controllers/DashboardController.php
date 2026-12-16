<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Models\User;
use App\Support\Settings;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Billing\Models\UsdtTransfer;
use Modules\Lines\Models\Line;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;

/** Operational numbers only: counts and timings, never message content. */
class DashboardController
{
    public function __invoke(): Response
    {
        $since = now()->subDay();
        $offlineCutoff = now()->subMinutes((int) Settings::get('offline_minutes', 30));

        return Inertia::render('Dashboard::Index', ['stats' => [
            'customers' => User::query()->whereDoesntHave('roles')->count(),
            'active_lines' => Line::query()->whereNull('suspended_at')->where('expires_at', '>', now())->count(),
            'expired_lines' => Line::query()->whereNull('suspended_at')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '<=', now()))->count(),
            'offline_senders' => Line::query()->whereNull('detached_at')->whereHas('sender', fn ($q) => $q->whereNull('revoked_at')
                ->where(fn ($w) => $w->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $offlineCutoff)))->distinct()->count('sender_device_id'),
            'events_24h' => LineEvent::query()->where('created_at', '>=', $since)->count(),
            'push_failed_24h' => EventEnvelope::query()->where('created_at', '>=', $since)->where('push_status', 'failed')->count(),
            'push_latency_ms' => $this->medianLatencyMs($since),
            'payments_in_review' => UsdtTransfer::query()->where('status', 'review')->count(),
        ]]);
    }

    private function medianLatencyMs($since): ?int
    {
        $ms = EventEnvelope::query()->where('created_at', '>=', $since)->whereNotNull('pushed_at')
            ->latest('id')->limit(5000)->get(['created_at', 'pushed_at'])
            ->map(fn ($e) => (int) $e->created_at->diffInMilliseconds($e->pushed_at))
            ->sort()->values();
        if ($ms->isEmpty()) {
            return null;
        }
        $mid = intdiv($ms->count(), 2);

        return $ms->count() % 2 ? $ms[$mid] : intdiv($ms[$mid - 1] + $ms[$mid], 2);
    }
}
