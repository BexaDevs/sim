<?php

namespace Tests\Support;

use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\SubscriptionInterface;
use Minishlink\WebPush\WebPush;

/** WebPush that never touches the network: answers each endpoint with a scripted HTTP status (default 201). */
class FakeWebPush extends WebPush
{
    /** @var array<string, int> endpoint => status */
    public array $statusFor = [];

    /** @var list<array{endpoint:string, payload:?string, options:array}> */
    public array $sent = [];

    /** @var list<array{endpoint:string, payload:?string, options:array}> */
    private array $queued = [];

    public function __construct() {}

    public function queueNotification(SubscriptionInterface $subscription, ?string $payload = null, array $options = [], array $auth = []): void
    {
        $this->queued[] = ['endpoint' => $subscription->getEndpoint(), 'payload' => $payload, 'options' => $options];
    }

    public function flush(?int $batchSize = null): \Generator
    {
        $queued = $this->queued;
        $this->queued = [];
        foreach ($queued as $item) {
            $this->sent[] = $item;
            $status = $this->statusFor[$item['endpoint']] ?? 201;
            $ok = $status >= 200 && $status < 300;
            yield new MessageSentReport(new Request('POST', $item['endpoint']), new Response($status), $ok, $ok ? 'OK' : "HTTP {$status}");
        }
    }

    public function countPendingNotifications(): int
    {
        return count($this->queued);
    }
}
