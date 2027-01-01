<?php

declare(strict_types=1);

namespace Modules\Link\Data;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Modules\Domain\Data\DomainData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;

final readonly class LinkData
{
    /**
     * @param  array<string, string>  $customParams
     * @param  list<int>  $pixelIds
     * @param  list<TargetingRuleData>  $targetingRules
     */
    public function __construct(
        public int $id,
        public string $publicId,
        public int $domainId,
        public ?int $userId,
        public string $slug,
        public string $originalUrl,
        public ?string $title,
        public LinkStatus $status,
        public RedirectType $redirectType,
        public bool $hasPassword,
        public ?string $passwordHash,
        public ?CarbonInterface $expiresAt,
        public ?int $maxClicks,
        public int $clicksCount,
        public ?CarbonInterface $lastClickedAt,
        public ?CarbonInterface $createdAt,
        public ?int $workspaceId = null,
        public array $customParams = [],
        public ?int $splashPageId = null,
        public bool $autoMediaSplash = false,
        public array $pixelIds = [],
        public array $targetingRules = [],
    ) {}

    public function shortUrl(DomainData $domain): string
    {
        return $domain->shortUrl($this->slug);
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt->isPast();
    }

    public function hasReachedClickLimit(): bool
    {
        return $this->maxClicks !== null && $this->clicksCount >= $this->maxClicks;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'public_id' => $this->publicId,
            'domain_id' => $this->domainId,
            'user_id' => $this->userId,
            'workspace_id' => $this->workspaceId,
            'slug' => $this->slug,
            'original_url' => $this->originalUrl,
            'custom_params' => $this->customParams,
            'title' => $this->title,
            'status' => $this->status->value,
            'redirect_type' => $this->redirectType->value,
            'has_password' => $this->hasPassword,
            'password_hash' => $this->passwordHash,
            'expires_at' => $this->expiresAt?->toIso8601String(),
            'max_clicks' => $this->maxClicks,
            'clicks_count' => $this->clicksCount,
            'last_clicked_at' => $this->lastClickedAt?->toIso8601String(),
            'created_at' => $this->createdAt?->toIso8601String(),
            'splash_page_id' => $this->splashPageId,
            'auto_media_splash' => $this->autoMediaSplash,
            'pixel_ids' => $this->pixelIds,
            'targeting_rules' => array_map(static fn (TargetingRuleData $r): array => $r->toArray(), $this->targetingRules),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $rawParams = is_array($data['custom_params'] ?? null) ? $data['custom_params'] : [];
        $customParams = [];
        foreach ($rawParams as $k => $v) {
            if (is_string($k) && (is_string($v) || is_numeric($v))) {
                $customParams[$k] = (string) $v;
            }
        }

        $pixelIds = array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            is_array($data['pixel_ids'] ?? null) ? $data['pixel_ids'] : [],
        ));

        $rules = [];
        if (is_array($data['targeting_rules'] ?? null)) {
            foreach ($data['targeting_rules'] as $rawRule) {
                if (is_array($rawRule)) {
                    $rules[] = TargetingRuleData::fromArray($rawRule);
                }
            }
        }

        return new self(
            id: (int) $data['id'],
            publicId: (string) $data['public_id'],
            domainId: (int) $data['domain_id'],
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
            slug: (string) $data['slug'],
            originalUrl: (string) $data['original_url'],
            title: isset($data['title']) ? (string) $data['title'] : null,
            status: LinkStatus::from((string) $data['status']),
            redirectType: RedirectType::from((int) $data['redirect_type']),
            hasPassword: (bool) $data['has_password'],
            passwordHash: isset($data['password_hash']) ? (string) $data['password_hash'] : null,
            expiresAt: isset($data['expires_at']) ? Carbon::parse((string) $data['expires_at']) : null,
            maxClicks: isset($data['max_clicks']) ? (int) $data['max_clicks'] : null,
            clicksCount: (int) $data['clicks_count'],
            lastClickedAt: isset($data['last_clicked_at']) ? Carbon::parse((string) $data['last_clicked_at']) : null,
            createdAt: isset($data['created_at']) ? Carbon::parse((string) $data['created_at']) : null,
            workspaceId: isset($data['workspace_id']) ? (int) $data['workspace_id'] : null,
            customParams: $customParams,
            splashPageId: isset($data['splash_page_id']) ? (int) $data['splash_page_id'] : null,
            autoMediaSplash: (bool) ($data['auto_media_splash'] ?? false),
            pixelIds: $pixelIds,
            targetingRules: $rules,
        );
    }
}
