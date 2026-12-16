<?php

namespace Modules\Relay\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\ReceiverDevice;
use Modules\Relay\Services\PushPayload;
use Modules\Relay\Services\ReceiverAttachment;

/** The receiver page registers itself here: public key for E2E plus its Web Push subscription. */
class DeviceController
{
    public function store(Request $request, ReceiverAttachment $attachment): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'public_key' => ['required', 'string', 'max:64', function ($attr, $value, $fail) {
                $raw = base64_decode((string) $value, true);
                if ($raw === false || strlen($raw) !== 32) {
                    $fail('The public key must be 32 bytes, base64.');
                }
            }],
            ...self::pushRules(),
        ]);

        $device = new ReceiverDevice([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'public_key' => $data['public_key'],
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'last_seen_at' => now(),
        ]);
        $device->fillPush($data['push']);
        $device->save();

        $result = $attachment->attachToAllLines($device);

        return response()->json(['device_id' => $device->id, 'attached_line_ids' => $result['attached'], 'full_line_ids' => $result['full']], 201);
    }

    public function updatePush(Request $request, ReceiverDevice $device): Response
    {
        $this->authorizeOwner($request, $device);
        $data = $request->validate(self::pushRules());
        $device->fillPush($data['push']);
        $device->last_seen_at = now();
        $device->save();

        return response()->noContent();
    }

    public function destroy(Request $request, ReceiverDevice $device, ReceiverAttachment $attachment): Response
    {
        $this->authorizeOwner($request, $device);
        $attachment->revoke($device);

        return response()->noContent();
    }

    /** POST /app/api/devices/{device}/test-push */
    public function testPush(Request $request, ReceiverDevice $device, PushGateway $push): JsonResponse
    {
        self::authorizeOwner($request, $device);
        $sent = $push->sendToDevice($device, PushPayload::forAlert(null, "test", ["ar" => "إشعار تجريبي من SimPing", "en" => "SimPing test notification"]));

        return response()->json(["sent" => $sent], 202);
    }

    public static function authorizeOwner(Request $request, ReceiverDevice $device): void
    {
        abort_unless($device->user_id === $request->user()->id && $device->revoked_at === null, 403);
    }

    private static function pushRules(): array
    {
        return [
            'push' => ['required', 'array'],
            'push.endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'push.keys.p256dh' => ['required', 'string', 'max:255'],
            'push.keys.auth' => ['required', 'string', 'max:255'],
        ];
    }
}
