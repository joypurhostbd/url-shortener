<?php

declare(strict_types=1);

namespace Modules\Domain\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Domain\Enums\DnsVerificationMethod;
use Modules\Domain\Enums\DomainStatus;

/**
 * Internal persistence model for short domains.
 * External modules must use Modules\Domain\Contracts\DomainResolver.
 *
 * @property int $id
 * @property string $public_id
 * @property string $host
 * @property string $scheme
 * @property bool $is_system
 * @property bool $is_default
 * @property DomainStatus $status
 * @property int|null $user_id
 * @property int|null $workspace_id
 * @property string|null $root_redirect_url
 * @property string|null $not_found_redirect_url
 * @property string|null $verification_token
 * @property DnsVerificationMethod $verification_method
 * @property Carbon|null $verified_at
 * @property Carbon|null $last_checked_at
 * @property string|null $verification_error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('domains')]
#[Fillable([
    'host',
    'scheme',
    'is_system',
    'is_default',
    'status',
    'user_id',
    'workspace_id',
    'root_redirect_url',
    'not_found_redirect_url',
    'verification_token',
    'verification_method',
    'verified_at',
    'last_checked_at',
    'verification_error',
])]
class Domain extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_default' => 'boolean',
            'status' => DomainStatus::class,
            'user_id' => 'integer',
            'workspace_id' => 'integer',
            'verification_method' => DnsVerificationMethod::class,
            'verified_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $domain): void {
            if (empty($domain->public_id)) {
                $domain->public_id = (string) Str::ulid();
            }
        });

        static::saving(function (self $domain): void {
            $domain->host = self::normalizeHost($domain->host);
            $domain->scheme = strtolower(trim($domain->scheme !== '' ? $domain->scheme : 'https'));

            if ($domain->is_default) {
                self::query()
                    ->where('is_default', true)
                    ->when($domain->exists, fn ($query) => $query->whereKeyNot($domain->getKey()))
                    ->update(['is_default' => false]);
            }
        });

        static::saved(function (self $domain): void {
            /** @var DomainResolver $resolver */
            $resolver = app(DomainResolver::class);
            $resolver->invalidateCache($domain->host, $domain->id);

            $originalHost = $domain->getOriginal('host');
            if (is_string($originalHost) && $originalHost !== '' && $originalHost !== $domain->host) {
                $resolver->invalidateCache($originalHost);
            }
        });

        static::deleted(function (self $domain): void {
            /** @var DomainResolver $resolver */
            $resolver = app(DomainResolver::class);
            $resolver->invalidateCache($domain->host, $domain->id);
        });
    }

    public static function normalizeHost(string $host): string
    {
        $trimmed = strtolower(trim($host));
        $trimmed = (string) preg_replace('#^https?://#', '', $trimmed);
        $trimmed = explode('/', $trimmed, 2)[0];
        $trimmed = explode(':', $trimmed, 2)[0];

        return rtrim($trimmed, '.');
    }

    public function toData(): DomainData
    {
        return new DomainData(
            id: $this->id,
            publicId: $this->public_id,
            host: $this->host,
            scheme: $this->scheme,
            isSystem: $this->is_system,
            isDefault: $this->is_default,
            status: $this->status,
            rootRedirectUrl: $this->root_redirect_url,
            notFoundRedirectUrl: $this->not_found_redirect_url,
            userId: $this->user_id,
            workspaceId: $this->workspace_id,
        );
    }
}
