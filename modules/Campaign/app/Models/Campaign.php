<?php

declare(strict_types=1);

namespace Modules\Campaign\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Campaign\Enums\RotatorMode;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $is_public
 * @property bool $rotator_enabled
 * @property RotatorMode $rotator_mode
 * @property int $rotator_cursor
 * @property int $views_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('campaigns')]
#[Fillable([
    'user_id',
    'workspace_id',
    'name',
    'slug',
    'description',
    'is_public',
    'rotator_enabled',
    'rotator_mode',
    'rotator_cursor',
    'views_count',
])]
class Campaign extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_public' => true,
        'rotator_enabled' => true,
        'rotator_mode' => 'sequential',
        'rotator_cursor' => 0,
        'views_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'workspace_id' => 'integer',
            'is_public' => 'boolean',
            'rotator_enabled' => 'boolean',
            'rotator_mode' => RotatorMode::class,
            'rotator_cursor' => 'integer',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $campaign): void {
            if (empty($campaign->public_id)) {
                $campaign->public_id = (string) Str::ulid();
            }
        });

        static::saving(function (self $campaign): void {
            $campaign->slug = strtolower(trim($campaign->slug));
        });
    }

    /**
     * @return HasMany<CampaignLink, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CampaignLink::class, 'campaign_id')->orderBy('sort_order')->orderBy('id');
    }
}
