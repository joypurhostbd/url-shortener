<?php

declare(strict_types=1);

namespace Modules\Cms\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property string $slug
 * @property string $title
 * @property string $content_markdown
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $show_in_footer
 * @property bool $is_published
 * @property int $sort_order
 */
#[Table('cms_pages')]
#[Fillable([
    'public_id',
    'slug',
    'title',
    'content_markdown',
    'meta_title',
    'meta_description',
    'show_in_footer',
    'is_published',
    'sort_order',
])]
class CustomPage extends Model
{
    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'show_in_footer' => true,
        'is_published' => true,
        'sort_order' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $page): void {
            if (empty($page->public_id)) {
                $page->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
