<?php

declare(strict_types=1);

namespace Modules\Integration\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Integration\Enums\WebhookEventType;
use Modules\Integration\Jobs\DeliverWebhookJob;
use Modules\Integration\Models\WebhookEndpoint;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Events\LinkClicked;

final class DispatchLinkClickedWebhooks implements ShouldQueue
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly LinkRepository $links,
    ) {}

    public function handle(LinkClicked $event): void
    {
        if (! $this->features->enabled(Feature::Integrations)) {
            return;
        }

        $ownerUserId = $event->ownerUserId;
        $slug = $event->slug;

        if ($slug === null) {
            $link = $this->links->findByPublicId($event->linkPublicId);
            if ($link === null) {
                return;
            }
            $ownerUserId = $link->userId;
            $slug = $link->slug;
        }

        if ($ownerUserId === null) {
            return;
        }

        $endpoints = WebhookEndpoint::query()
            ->where('user_id', $ownerUserId)
            ->where('is_active', true)
            ->get();

        $payload = [
            'event' => WebhookEventType::LinkClicked->value,
            'occurred_at' => $event->clickedAtIso,
            'data' => [
                'link_public_id' => $event->linkPublicId,
                'slug' => $slug,
                'referer' => $event->referer,
            ],
        ];

        foreach ($endpoints as $endpoint) {
            if (in_array(WebhookEventType::LinkClicked->value, $endpoint->events, true)) {
                DeliverWebhookJob::dispatch($endpoint->id, WebhookEventType::LinkClicked->value, $payload);
            }
        }
    }
}
