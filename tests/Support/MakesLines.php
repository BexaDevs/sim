<?php

namespace Tests\Support;

use App\Models\User;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\SenderDevice;
use Modules\Relay\Models\ReceiverDevice;

/** Factories-in-a-trait for lines, senders and receivers. */
trait MakesLines
{
    /** @return array{0: SenderDevice, 1: string} device and its plain token */
    protected function makeSender(User $user): array
    {
        $device = SenderDevice::query()->create(['user_id' => $user->id, 'name' => 'Phone', 'token_hash' => str_repeat('0', 64), 'last_seen_at' => now()]);

        return [$device, $device->issueToken()];
    }

    protected function makeLine(User $user, ?SenderDevice $sender = null, array $attrs = []): Line
    {
        $sender ??= $this->makeSender($user)[0];

        return Line::query()->create([
            'user_id' => $user->id,
            'sender_device_id' => $sender->id,
            'subscription_id' => random_int(1, 1_000_000),
            'slot_index' => 0,
            'label' => 'SIM 1',
            'expires_at' => now()->addMonth(),
            ...$attrs,
        ]);
    }

    protected function devicePayload(string $name = 'iPhone'): array
    {
        return [
            'name' => $name,
            'public_key' => base64_encode(random_bytes(32)),
            'push' => ['endpoint' => 'https://web.push.apple.com/'.bin2hex(random_bytes(8)), 'keys' => ['p256dh' => 'BPcMbnWQL5GOYX5LKZXT6sLmHiMsJSiEvIFvfcDvX7IZ9qqtq68onpTPEYmyxSQNiH7UD98AUcQ12kBoxz0s', 'auth' => 'CxVX6QsVToEGEcjfYPqXQw']],
        ];
    }

    protected function makeReceiver(User $user, string $name = 'iPhone'): ReceiverDevice
    {
        $id = $this->actingAs($user)->postJson('/app/api/devices', $this->devicePayload($name))->assertCreated()->json('device_id');

        return ReceiverDevice::query()->findOrFail($id);
    }
}
