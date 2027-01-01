<?php

declare(strict_types=1);

namespace Modules\Link\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\LinkData;
use Modules\Link\Data\TargetingRuleData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;

/**
 * Internal persistence model for shortened links.
 * External modules must interact via Modules\Link\Contracts\LinkRepository or Actions.
 *
 * @property int $id
 * @property string $public_id
 * @property int $domain_id
 * @property int|null $user_id
 * @property int|null $workspace_id
 * @property string|null $anonymous_token
 * @property string $slug
 * @property string $original_url
 * @property array<string, string>|null $custom_params
 * @property string|null $title
 * @property LinkStatus $status
 * @property RedirectType $redirect_type
 * @property int|null $splash_page_id
 * @property bool $auto_media_splash
 * @property string|null $password_hash
 * @property Carbon|null $expires_at
 * @property int|null $max_clicks
 * @property int $clicks_count
 * @property Carbon|null $last_clicked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('links')]
#[Fillable([
    'domain_id',
    'user_id',
    'workspace_id',
    'anonymous_token',
    'slug',
    'original_url',
    'custom_params',
    'title',
    'status',
    'redirect_type',
    'splash_page_id',
    'auto_media_splash',
    'password_hash',
    'expires_at',
    'max_clicks',
    'clicks_count',
    'last_clicked_at',
])]
#[Hidden(['password_hash', 'anonymous_token'])]
class Link extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'clicks_count' => 0,
        'auto_media_splash' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'domain_id' => 'integer',
            'user_id' => 'integer',
            'workspace_id' => 'integer',
            'custom_params' => 'array',
            'status' => LinkStatus::class,
            'redirect_type' => RedirectType::class,
            'splash_page_id' => 'integer',
            'auto_media_splash' => 'boolean',
            'expires_at' => 'datetime',
            'max_clicks' => 'integer',
            'clicks_count' => 'integer',
            'last_clicked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $link): void {
            if (empty($link->public_id)) {
                $link->public_id = (string) Str::ulid();
            }
        });

        static::saved(function (self $link): void {
            /** @var LinkRepository $repository */
            $repository = app(LinkRepository::class);
            $repository->invalidateCache($link->domain_id, $link->slug);

            $originalSlug = $link->getOriginal('slug');
            $originalDomainId = $link->getOriginal('domain_id');

            if (is_string($originalSlug) && is_numeric($originalDomainId)) {
                if ($originalSlug !== $link->slug || (int) $originalDomainId !== $link->domain_id) {
                    $repository->invalidateCache((int) $originalDomainId, $originalSlug);
                }
            }
        });

        static::deleted(function (self $link): void {
            /** @var LinkRepository $repository */
            $repository = app(LinkRepository::class);
            $repository->invalidateCache($link->domain_id, $link->slug);
        });

        static::restored(function (self $link): void {
            /** @var LinkRepository $repository */
            $repository = app(LinkRepository::class);
            $repository->invalidateCache($link->domain_id, $link->slug);
        });
    }

    /**
     * @return HasMany<LinkTargetingRule, $this>
     */
    public function targetingRules(): HasMany
    {
        return $this->hasMany(LinkTargetingRule::class, 'link_id')->orderBy('priority')->orderBy('id');
    }

    /**
     * @return list<int>
     */
    public function attachedPixelIds(): array
    {
        return array_values(
            DB::table('link_pixels')
                ->where('link_id', $this->id)
                ->pluck('pixel_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        );
    }

    public function toData(): LinkData
    {
        $collection = $this->relationLoaded('targetingRules')
            ? $this->targetingRules
            : $this->targetingRules()->get();

        $rules = array_values(
            $collection->map(static fn (LinkTargetingRule $r): TargetingRuleData => $r->toData())->all(),
        );

        $params = $this->custom_params ?? [];

        return new LinkData(
            id: $this->id,
            publicId: $this->public_id,
            domainId: $this->domain_id,
            userId: $this->user_id,
            slug: $this->slug,
            originalUrl: $this->original_url,
            title: $this->title,
            status: $this->status,
            redirectType: $this->redirect_type,
            hasPassword: $this->password_hash !== null && $this->password_hash !== '',
            passwordHash: $this->password_hash,
            expiresAt: $this->expires_at,
            maxClicks: $this->max_clicks,
            clicksCount: $this->clicks_count,
            lastClickedAt: $this->last_clicked_at,
            createdAt: $this->created_at,
            workspaceId: $this->workspace_id,
            customParams: $params,
            splashPageId: $this->splash_page_id,
            autoMediaSplash: $this->auto_media_splash,
            pixelIds: $this->attachedPixelIds(),
            targetingRules: $rules,
        );
    }
}
