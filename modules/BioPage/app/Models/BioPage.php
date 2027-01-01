<?php

declare(strict_types=1);

namespace Modules\BioPage\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\BioPage\Data\BioThemeData;

/**
 * Internal persistence model for Bio Pages.
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $domain_id
 * @property string $slug
 * @property string $title
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property array<string, mixed> $theme
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_published
 * @property int $views_count
 * @property Carbon|null $last_viewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('bio_pages')]
#[Fillable([
    'user_id',
    'domain_id',
    'slug',
    'title',
    'bio',
    'avatar_path',
    'theme',
    'seo_title',
    'seo_description',
    'is_published',
    'views_count',
    'last_viewed_at',
])]
class BioPage extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'views_count' => 0,
        'is_published' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'domain_id' => 'integer',
            'theme' => 'array',
            'is_published' => 'boolean',
            'views_count' => 'integer',
            'last_viewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $page): void {
            if (empty($page->public_id)) {
                $page->public_id = (string) Str::ulid();
            }
        });

        static::saving(function (self $page): void {
            $page->slug = strtolower(trim($page->slug));
        });
    }

    /**
     * @return HasMany<BioBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(BioBlock::class, 'bio_page_id')->orderBy('sort_order')->orderBy('id');
    }

    public function themeData(): BioThemeData
    {
        return BioThemeData::fromArray($this->theme);
    }
}
