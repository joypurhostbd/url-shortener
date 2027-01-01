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
     * @return array{
     *     id: int,
     *     public_id: string,
     *     domain_id: int,
     *     user_id: int|null,
     *     slug: string,
     *     original_url: string,
     *     title: string|null,
     *     status: string,
     *     redirect_type: int,
     *     has_password: bool,
     *     password_hash: string|null,
     *     expires_at: string|null,
     *     max_clicks: int|null,
     *     clicks_count: int,
     *     last_clicked_at: string|null,
     *     created_at: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'public_id' => $this->publicId,
            'domain_id' => $this->domainId,
            'user_id' => $this->userId,
            'slug' => $this->slug,
            'original_url' => $this->originalUrl,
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
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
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
        );
    }
}
