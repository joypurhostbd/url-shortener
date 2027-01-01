<?php

declare(strict_types=1);

namespace Modules\Appearance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Appearance\Contracts\ThemeResolver;
use Modules\Appearance\Data\AdSlotData;
use Modules\Appearance\Services\SafeHtmlSanitizer;

/**
 * @property int $id
 * @property string $public_id
 * @property string $placement
 * @property string $name
 * @property string|null $image_url
 * @property string|null $target_url
 * @property string|null $alt_text
 * @property string|null $html_snippet
 * @property bool $is_active
 * @property bool $hide_for_paid_plans
 * @property int $impressions_count
 */
#[Table('ad_slots')]
#[Fillable([
    'public_id',
    'placement',
    'name',
    'image_url',
    'target_url',
    'alt_text',
    'html_snippet',
    'is_active',
    'hide_for_paid_plans',
    'impressions_count',
])]
class AdSlot extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => false,
        'hide_for_paid_plans' => true,
        'impressions_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $slot): void {
            if (empty($slot->public_id)) {
                $slot->public_id = (string) Str::ulid();
            }
        });

        static::saving(static function (self $slot): void {
            $slot->html_snippet = (new SafeHtmlSanitizer)->sanitize($slot->html_snippet);
        });

        static::saved(static function (): void {
            if (app()->bound(ThemeResolver::class)) {
                app(ThemeResolver::class)->flushCache();
            }
        });

        static::deleted(static function (): void {
            if (app()->bound(ThemeResolver::class)) {
                app(ThemeResolver::class)->flushCache();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hide_for_paid_plans' => 'boolean',
            'impressions_count' => 'integer',
        ];
    }

    public function toData(): AdSlotData
    {
        return new AdSlotData(
            placement: $this->placement,
            name: $this->name,
            imageUrl: $this->image_url,
            targetUrl: $this->target_url,
            altText: $this->alt_text,
            htmlSnippet: (new SafeHtmlSanitizer)->sanitize($this->html_snippet),
            hideForPaidPlans: $this->hide_for_paid_plans,
        );
    }
}
