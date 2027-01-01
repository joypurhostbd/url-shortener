<?php

declare(strict_types=1);

namespace Modules\Domain\Data;

use Modules\Domain\Enums\DomainStatus;

final readonly class DomainData
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $host,
        public string $scheme,
        public bool $isSystem,
        public bool $isDefault,
        public DomainStatus $status,
        public ?string $rootRedirectUrl = null,
        public ?string $notFoundRedirectUrl = null,
    ) {}

    public function isActive(): bool
    {
        return $this->status === DomainStatus::Active;
    }

    public function baseUrl(): string
    {
        return sprintf('%s://%s', $this->scheme, $this->host);
    }

    public function shortUrl(string $slug): string
    {
        return $this->baseUrl().'/'.ltrim($slug, '/');
    }

    /**
     * @return array{
     *     id: int,
     *     public_id: string,
     *     host: string,
     *     scheme: string,
     *     is_system: bool,
     *     is_default: bool,
     *     status: string,
     *     root_redirect_url: string|null,
     *     not_found_redirect_url: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'public_id' => $this->publicId,
            'host' => $this->host,
            'scheme' => $this->scheme,
            'is_system' => $this->isSystem,
            'is_default' => $this->isDefault,
            'status' => $this->status->value,
            'root_redirect_url' => $this->rootRedirectUrl,
            'not_found_redirect_url' => $this->notFoundRedirectUrl,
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
            host: (string) $data['host'],
            scheme: (string) $data['scheme'],
            isSystem: (bool) $data['is_system'],
            isDefault: (bool) $data['is_default'],
            status: DomainStatus::from((string) $data['status']),
            rootRedirectUrl: isset($data['root_redirect_url']) ? (string) $data['root_redirect_url'] : null,
            notFoundRedirectUrl: isset($data['not_found_redirect_url']) ? (string) $data['not_found_redirect_url'] : null,
        );
    }
}
