<?php

declare(strict_types=1);

namespace Modules\Splash\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Splash\Data\SplashPageData;
use Modules\Splash\Enums\OverlayType;
use Modules\Splash\Enums\SplashKind;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $name
 * @property SplashKind $kind
 * @property OverlayType|null $overlay_type
 * @property string $headline
 * @property string|null $message
 * @property string|null $cta_label
 * @property string|null $cta_url
 * @property int $countdown_seconds
 * @property string $brand_color
 * @property array<string, mixed>|null $config
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('splash_pages')]
#[Fillable([
    'user_id',
    'workspace_id',
    'name',
    'kind',
    'overlay_type',
    'headline',
    'message',
    'cta_label',
    'cta_url',
    'countdown_seconds',
    'brand_color',
    'config',
    'is_active',
])]
class SplashPage extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'countdown_seconds' => 5,
        'brand_color' => '#4F46E5',
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'workspace_id' => 'integer',
            'kind' => SplashKind::class,
            'overlay_type' => OverlayType::class,
            'countdown_seconds' => 'integer',
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $splash): void {
            if (empty($splash->public_id)) {
                $splash->public_id = (string) Str::ulid();
            }
        });
    }

    public function toData(): SplashPageData
    {
        return new SplashPageData(
            id: $this->id,
            publicId: $this->public_id,
            name: $this->name,
            kind: $this->kind,
            overlayType: $this->overlay_type,
            headline: $this->headline,
            message: $this->message,
            ctaLabel: $this->cta_label,
            ctaUrl: $this->cta_url,
            countdownSeconds: $this->countdown_seconds,
            brandColor: $this->brand_color,
            config: is_array($this->config) ? $this->config : [],
        );
    }
}
