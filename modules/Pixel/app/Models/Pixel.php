<?php

declare(strict_types=1);

namespace Modules\Pixel\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Pixel\Data\PixelData;
use Modules\Pixel\Enums\PixelProvider;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $name
 * @property PixelProvider $provider
 * @property string $pixel_id
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('pixels')]
#[Fillable(['user_id', 'workspace_id', 'name', 'provider', 'pixel_id', 'is_active'])]
class Pixel extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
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
            'provider' => PixelProvider::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $pixel): void {
            if (empty($pixel->public_id)) {
                $pixel->public_id = (string) Str::ulid();
            }
        });
    }

    public function toData(): PixelData
    {
        return new PixelData(
            id: $this->id,
            publicId: $this->public_id,
            name: $this->name,
            provider: $this->provider,
            pixelId: $this->pixel_id,
            isActive: $this->is_active,
        );
    }
}
