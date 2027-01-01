<?php

declare(strict_types=1);

namespace Modules\Integration\Listeners;

use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Integration\Enums\WebhookEventType;
use Modules\Integration\Jobs\DeliverWebhookJob;
use Modules\Integration\Models\WebhookEndpoint;
use Modules\Link\Events\LinkCreated;

final class DispatchLinkCreatedWebhooks
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly DomainResolver $domains,
    ) {}

    public function handle(LinkCreated $event): void
    {
        if (! $this->features->enabled(Feature::Integrations) || $event->link->userId === null) {
            return;
        }

        $endpoints = WebhookEndpoint::query()
            ->where('user_id', $event->link->userId)
            ->where('is_active', true)
            ->get();

        $domain = $this->domains->resolveById($event->link->domainId) ?? $this->domains->defaultDomain();

        $payload = [
            'event' => WebhookEventType::LinkCreated->value,
            'occurred_at' => now()->toIso8601String(),
            'data' => [
                'public_id' => $event->link->publicId,
                'slug' => $event->link->slug,
                'short_url' => $domain->shortUrl($event->link->slug),
                'original_url' => $event->link->originalUrl,
                'title' => $event->link->title,
            ],
        ];

        foreach ($endpoints as $endpoint) {
            if (in_array(WebhookEventType::LinkCreated->value, $endpoint->events, true)) {
                DeliverWebhookJob::dispatch($endpoint->id, WebhookEventType::LinkCreated->value, $payload);
            }
        }
    }
}
