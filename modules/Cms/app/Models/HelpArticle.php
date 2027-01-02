<?php

declare(strict_types=1);

namespace Modules\Cms\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Concerns\HasPublicId;

/**
 * @property int $id
 * @property string $public_id
 * @property int $category_id
 * @property string $slug
 * @property string $question
 * @property string $answer_markdown
 * @property bool $is_featured
 * @property bool $is_published
 * @property int $helpful_yes
 * @property int $helpful_no
 * @property int $sort_order
 * @property-read HelpCategory $category
 */
#[Table('cms_help_articles')]
#[Fillable([
    'public_id',
    'category_id',
    'slug',
    'question',
    'answer_markdown',
    'is_featured',
    'is_published',
    'helpful_yes',
    'helpful_no',
    'sort_order',
])]
class HelpArticle extends Model
{
    use HasPublicId;
    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_featured' => false,
        'is_published' => true,
        'helpful_yes' => 0,
        'helpful_no' => 0,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'helpful_yes' => 'integer',
            'helpful_no' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<HelpCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(HelpCategory::class, 'category_id');
    }
}
