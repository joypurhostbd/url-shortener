<?php

declare(strict_types=1);

namespace Modules\QrCode\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\QrCode\Data\QrStyleData;
use Modules\QrCode\Enums\QrType;

/**
 * Internal persistence model for QR codes.
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $link_id
 * @property string $name
 * @property QrType $type
 * @property array<string, mixed> $payload
 * @property array<string, mixed> $style
 * @property string|null $logo_path
 * @property bool $is_dynamic
 * @property bool $is_public
 * @property int $scans_count
 * @property Carbon|null $last_scanned_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('qr_codes')]
#[Fillable([
    'user_id',
    'link_id',
    'name',
    'type',
    'payload',
    'style',
    'logo_path',
    'is_dynamic',
    'is_public',
    'scans_count',
    'last_scanned_at',
])]
class QrCode extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'scans_count' => 0,
        'is_dynamic' => false,
        'is_public' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'link_id' => 'integer',
            'type' => QrType::class,
            'payload' => 'array',
            'style' => 'array',
            'is_dynamic' => 'boolean',
            'is_public' => 'boolean',
            'scans_count' => 'integer',
            'last_scanned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $qr): void {
            if (empty($qr->public_id)) {
                $qr->public_id = (string) Str::ulid();
            }
        });
    }

    public function styleData(): QrStyleData
    {
        return QrStyleData::fromArray($this->style);
    }
}
