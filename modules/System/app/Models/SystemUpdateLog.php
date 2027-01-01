<?php

declare(strict_types=1);

namespace Modules\System\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\System\Enums\UpdateStatus;

/**
 * @property int $id
 * @property string $public_id
 * @property string $from_version
 * @property string $to_version
 * @property string $release_url
 * @property string $sha256
 * @property UpdateStatus $status
 * @property string|null $backup_path
 * @property int|null $triggered_by_user_id
 * @property string|null $error_message
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
#[Table('system_update_logs')]
#[Fillable([
    'public_id',
    'from_version',
    'to_version',
    'release_url',
    'sha256',
    'status',
    'backup_path',
    'triggered_by_user_id',
    'error_message',
    'started_at',
    'completed_at',
])]
class SystemUpdateLog extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'checking',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $log): void {
            if (empty($log->public_id)) {
                $log->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UpdateStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }
}
