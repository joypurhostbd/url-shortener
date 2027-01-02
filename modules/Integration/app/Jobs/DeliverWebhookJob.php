<?php

declare(strict_types=1);

namespace Modules\Integration\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Modules\Integration\Models\WebhookDelivery;
use Modules\Integration\Models\WebhookEndpoint;
use Modules\Moderation\Contracts\UrlSafetyChecker;

final class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $endpointId,
        public readonly string $eventName,
        public readonly array $payload,
    ) {}

    public function handle(UrlSafetyChecker $urlSafety): void
    {
        $endpoint = WebhookEndpoint::query()->whereKey($this->endpointId)->where('is_active', true)->first();

        if (! $endpoint instanceof WebhookEndpoint) {
            return;
        }

        // Re-verify target URL against SSRF/private IP rules at delivery time
        $safety = $urlSafety->check($endpoint->url);
        if (! $safety->allowed) {
            WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $endpoint->id,
                'event_name' => $this->eventName,
                'payload' => $this->payload,
                'response_status' => 0,
                'response_body' => 'Blocked by URL safety policy: '.($safety->reason ?? 'unsafe target'),
                'succeeded' => false,
                'duration_ms' => 0,
                'delivered_at' => now(),
            ]);

            return;
        }

        $jsonBody = json_encode($this->payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $jsonBody, $endpoint->decryptedSecret());
        $timeout = max(3, (int) config('integration.webhook_timeout_seconds', 10));

        $started = microtime(true);
        $status = null;
        $body = null;
        $succeeded = false;
        $shouldRetry = false;
        $transportException = null;

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-JoypurHost-Event' => $this->eventName,
                'X-JoypurHost-Signature' => 'sha256='.$signature,
            ])
                ->withoutRedirecting()
                ->timeout($timeout)
                ->withBody($jsonBody, 'application/json')
                ->post($endpoint->url);

            $status = $response->status();
            $succeeded = $response->successful();
            $shouldRetry = $status >= 500 || $status === 429;
            $body = $succeeded
                ? "HTTP {$status} OK"
                : ($response->redirect()
                    ? "HTTP {$status} Redirect rejected for SSRF safety"
                    : "HTTP {$status} delivery failed");
        } catch (\Throwable $e) {
            $body = 'Transport error: '.class_basename($e);
            $shouldRetry = true;
            $transportException = $e;
        }

        $durationMs = (int) round((microtime(true) - $started) * 1000);

        WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $endpoint->id,
            'event_name' => $this->eventName,
            'payload' => $this->payload,
            'response_status' => $status,
            'response_body' => $body,
            'succeeded' => $succeeded,
            'duration_ms' => $durationMs,
            'delivered_at' => now(),
        ]);

        $endpoint->update([
            'last_triggered_at' => now(),
            'failure_count' => $succeeded ? 0 : ($endpoint->failure_count + 1),
        ]);

        if ($shouldRetry && $this->attempts() < $this->tries) {
            if ($transportException !== null) {
                throw $transportException;
            }

            $delay = $this->backoff[$this->attempts() - 1] ?? 60;
            $this->release($delay);
        }
    }
}
