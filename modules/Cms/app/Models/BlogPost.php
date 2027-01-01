<?php

declare(strict_types=1);

namespace Modules\Cms\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Cms\Enums\ContentStatus;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $category_id
 * @property int|null $author_id
 * @property string $slug
 * @property string $title
 * @property string|null $excerpt
 * @property string $content_markdown
 * @property string|null $featured_image_url
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property ContentStatus $status
 * @property Carbon|null $published_at
 * @property int $views_count
 * @property-read BlogCategory|null $category
 * @property-read User|null $author
 */
#[Table('cms_blog_posts')]
#[Fillable([
    'public_id',
    'category_id',
    'author_id',
    'slug',
    'title',
    'excerpt',
    'content_markdown',
    'featured_image_url',
    'meta_title',
    'meta_description',
    'status',
    'published_at',
    'views_count',
])]
class BlogPost extends Model
{
    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'draft',
        'views_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $post): void {
            if (empty($post->public_id)) {
                $post->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BlogCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
