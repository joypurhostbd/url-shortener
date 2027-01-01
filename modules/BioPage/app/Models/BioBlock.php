<?php

declare(strict_types=1);

namespace Modules\BioPage\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\BioPage\Enums\BioBlockType;

/**
 * Internal persistence model for Bio Page widget blocks.
 *
 * @property int $id
 * @property string $public_id
 * @property int $bio_page_id
 * @property BioBlockType $type
 * @property array<string, mixed> $data
 * @property int $sort_order
 * @property bool $is_active
 * @property int $clicks_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('bio_blocks')]
#[Fillable([
    'bio_page_id',
    'type',
    'data',
    'sort_order',
    'is_active',
    'clicks_count',
])]
class BioBlock extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
        'clicks_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bio_page_id' => 'integer',
            'type' => BioBlockType::class,
            'data' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'clicks_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $block): void {
            if (empty($block->public_id)) {
                $block->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return BelongsTo<BioPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(BioPage::class, 'bio_page_id');
    }

    /**
     * Convert whitelisted YouTube/Vimeo video URLs into safe embed URLs.
     */
    public function safeVideoEmbedUrl(): ?string
    {
        $raw = trim((string) ($this->data['url'] ?? ''));

        if ($raw === '') {
            return null;
        }

        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $raw, $m) === 1) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }

        if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $raw, $m) === 1) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }
}
