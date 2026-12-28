<?php

namespace Modules\Relay\Services;

use Illuminate\Support\Collection;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Modules\Lines\Models\Line;
use Modules\Relay\Contracts\PushGateway;
use Modules\Relay\Models\EventEnvelope;
use Modules\Relay\Models\ReceiverDevice;

/** Sends pushes through the browsers' push services (Apple, Google, Mozilla) with VAPID. No Firebase. */
class WebPushGateway implements PushGateway
{
    public const OPTIONS = ['TTL' => 86400, 'urgency' => 'high'];

    public function __construct(private WebPushFactory $factory) {}

    public function sendEnvelopes(Collection $envelopes): void
    {
        $webPush = $this->factory->make();
        $queued = [];

        foreach ($envelopes as $envelope) {
            $envelope->loadMissing(['receiver', 'event']);
            $device = $envelope->receiver;
            if (! $webPush || ! $device || $device->revoked_at || ! $device->pushSubscription()) {
                $envelope->forceFill(['push_status' => 'skipped'])->save();

                continue;
            }
            $webPush->queueNotification($this->subscription($device), PushPayload::forEnvelope($envelope), self::optionsFor($envelope));
            $queued[] = $envelope;
        }

        if ($queued === []) {
            return;
        }

        // flush() yields one report per queued notification, in queue order.
        $i = 0;
        foreach ($webPush->flush() as $report) {
            $envelope = $queued[$i++] ?? null;
            if ($envelope) {
                $this->record($envelope, $report);
            }
        }
    }

    public function sendAlert(Line $line, string $code, array $text): void
    {
        $payload = PushPayload::forAlert($line, $code, $text);
        foreach ($line->activeReceivers() as $device) {
            $this->sendToDevice($device, $payload);
        }
    }

    public function sendToDevice(ReceiverDevice $device, string $payload): bool
    {
        $webPush = $this->factory->make();
        if (! $webPush || ! $device->pushSubscription()) {
            return false;
        }
        $webPush->queueNotification($this->subscription($device), $payload, self::OPTIONS);
        $ok = false;
        foreach ($webPush->flush() as $report) {
            $ok = $report->isSuccess();
            $this->forgetIfExpired($device, $report);
        }

        return $ok;
    }

    /** Repeats share a topic, so a phone that was offline receives one of them, not all. */
    private static function optionsFor(EventEnvelope $envelope): array
    {
        return $envelope->push_attempts === 0 ? self::OPTIONS : [...self::OPTIONS, 'topic' => md5("env-{$envelope->id}")];
    }

    private function record(EventEnvelope $envelope, MessageSentReport $report): void
    {
        $attempts = $envelope->push_attempts + 1;
        if ($report->isSuccess()) {
            $envelope->forceFill(['push_status' => 'sent', 'push_attempts' => $attempts, 'push_error' => null, 'pushed_at' => now()])->save();

            return;
        }

        $expired = $this->forgetIfExpired($envelope->receiver, $report);
        $envelope->forceFill([
            'push_status' => 'failed',
            'push_attempts' => $attempts,
            'push_error' => $expired ? 'subscription_expired' : substr($report->getReason(), 0, 255),
        ])->save();
    }

    private function forgetIfExpired(ReceiverDevice $device, MessageSentReport $report): bool
    {
        if (! $report->isSubscriptionExpired()) {
            return false;
        }
        $device->forceFill(['push_endpoint' => null, 'push_failed_at' => now()])->save();

        return true;
    }

    private function subscription(ReceiverDevice $device): Subscription
    {
        return Subscription::create([...$device->pushSubscription(), 'contentEncoding' => 'aes128gcm']);
    }
}
