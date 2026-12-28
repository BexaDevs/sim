<?php

namespace Modules\Lines\Http\Controllers\Admin;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\Rule;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\LineExtension;
use Modules\Lines\Models\SenderDevice;
use Modules\Lines\Services\Extender;
use Modules\Lines\Services\LineReservation;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\LineEvent;
use Modules\Relay\Models\ReceiverDevice;
use Modules\Relay\Services\ReceiverAttachment;

class LineController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['status' => ['nullable', 'in:active,expired,suspended'], 'online' => ['nullable', 'in:yes,no'], 'q' => ['nullable', 'string', 'max:100']]);
        $cutoff = now()->subMinutes((int) Settings::get('offline_minutes', 30));

        $lines = Line::query()->with(['sender', 'user'])
            ->when($filters['status'] ?? null, fn ($q, $s) => match ($s) {
                'suspended' => $q->whereNotNull('suspended_at'),
                'active' => $q->whereNull('suspended_at')->where('expires_at', '>', now()),
                'expired' => $q->whereNull('suspended_at')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '<=', now())),
            })
            ->when($filters['online'] ?? null, fn ($q, $o) => $o === 'yes'
                ? $q->whereHas('sender', fn ($s) => $s->where('last_seen_at', '>=', $cutoff))
                : $q->whereHas('sender', fn ($s) => $s->where(fn ($w) => $w->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $cutoff))))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('label', 'like', "%{$term}%")->orWhere('carrier', 'like', "%{$term}%")->orWhere('phone_number', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%"))))
            ->orderByDesc('id')->paginate(25)->withQueryString()
            ->through(fn (Line $l) => AdminLineData::row($l));

        return Inertia::render('Lines::Index', ['lines' => $lines, 'filters' => $filters]);
    }

    public function show(Line $line): Response
    {
        $line->load(['sender', 'user']);
        $status = $line->sender?->last_status ?? [];

        return Inertia::render('Lines::Show', [
            'line' => AdminLineData::row($line),
            'sender' => $line->sender ? [
                'id' => $line->sender->id,
                'name' => $line->sender->name,
                'app_version' => $line->sender->app_version,
                'revoked' => $line->sender->revoked_at !== null,
                'battery' => $status['battery'] ?? null,
                'charging' => $status['charging'] ?? null,
                'network' => $status['network'] ?? null,
                'sms_permission' => $status['sms_permission'] ?? null,
            ] : null,
            'receivers' => $line->activeReceivers()->map(fn (ReceiverDevice $d) => [
                'id' => $d->id, 'name' => $d->name, 'push' => $d->push_endpoint !== null, 'last_seen_at' => $d->last_seen_at?->toIso8601String(),
            ])->values(),
            // Push delivery diagnostics only: status per envelope, never the ciphertext.
            'deliveries' => EventEnvelope::query()->with('receiver:id,name')
                ->whereIn('line_event_id', LineEvent::query()->select('id')->where('line_id', $line->id))
                ->orderByDesc('id')->limit(10)
                ->get(['id', 'receiver_device_id', 'push_status', 'push_attempts', 'push_error', 'created_at', 'pushed_at', 'delivered_at', 'shown_at'])
                ->map(fn (EventEnvelope $e) => [
                    'id' => $e->id, 'receiver' => $e->receiver?->name, 'status' => $e->push_status, 'attempts' => $e->push_attempts,
                    'error' => $e->push_error, 'created_at' => $e->created_at?->toIso8601String(),
                    'pushed_at' => $e->pushed_at?->toIso8601String(), 'delivered_at' => $e->delivered_at?->toIso8601String(),
                    'shown_at' => $e->shown_at?->toIso8601String(),
                ]),
            'extensions' => LineExtension::query()->with('admin:id,name')->where('line_id', $line->id)->orderByDesc('id')->limit(50)->get()
                ->map(fn (LineExtension $e) => [
                    'id' => $e->id, 'months' => $e->months, 'days' => $e->days, 'source' => $e->source, 'reference' => $e->reference, 'note' => $e->note,
                    'admin' => $e->admin?->name, 'expires_after' => $e->expires_after->toIso8601String(), 'created_at' => $e->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function extend(Request $request, Line $line, Extender $extender): RedirectResponse
    {
        $data = $request->validate(['months' => ['required', 'integer', 'min:1', 'max:60'], 'note' => ['nullable', 'string', 'max:255']]);
        $extender->extend($line, $data['months'], 'manual', null, $data['note'] ?? null, $request->user());

        return back()->with('success', __('admin.saved'));
    }

    /** Name and phone number shown for the line. */
    public function update(Request $request, Line $line): RedirectResponse
    {
        $request->merge(['phone_number' => LineReservation::normalizePhone($request->input('phone_number')) ?: null]);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'phone_number' => ['nullable', 'regex:/^\+?\d{6,15}$/', Rule::unique('lines', 'phone_number')->ignore($line->id)],
        ]);
        $line->update($data);

        return back()->with('success', __('admin.saved'));
    }

    public function destroyReserved(Line $line): RedirectResponse
    {
        abort_if($line->isLinked(), 422);
        $line->delete();

        return redirect("/admin/customers/{$line->user_id}")->with('success', __('admin.deleted'));
    }

    public function suspend(Line $line): RedirectResponse
    {
        $line->forceFill(['suspended_at' => now()])->save();

        return back()->with('success', __('admin.saved'));
    }

    public function unsuspend(Line $line): RedirectResponse
    {
        $line->forceFill(['suspended_at' => null])->save();

        return back()->with('success', __('admin.saved'));
    }

    public function maxReceivers(Request $request, Line $line, ReceiverAttachment $attachment): RedirectResponse
    {
        $data = $request->validate(['max_receivers' => ['nullable', 'integer', 'min:1', 'max:20']]);
        $line->forceFill(['max_receivers' => $data['max_receivers']])->save();
        $attachment->attachUserDevicesToLine($line->fresh());

        return back()->with('success', __('admin.saved'));
    }

    public function revokeSender(SenderDevice $sender): RedirectResponse
    {
        $sender->forceFill(['revoked_at' => now()])->save();

        return back()->with('success', __('admin.saved'));
    }

    public function revokeReceiver(ReceiverDevice $device, ReceiverAttachment $attachment): RedirectResponse
    {
        $attachment->revoke($device);

        return back()->with('success', __('admin.saved'));
    }
}
