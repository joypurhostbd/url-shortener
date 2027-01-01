<?php

declare(strict_types=1);

namespace Modules\Integration\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $slack_team_id
 * @property string $team_name
 * @property int|null $default_domain_id
 * @property bool $is_active
 */
#[Table('slack_installations')]
#[Fillable([
    'public_id',
    'user_id',
    'workspace_id',
    'slack_team_id',
    'team_name',
    'default_domain_id',
    'is_active',
])]
class SlackInstallation extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $installation): void {
            if (empty($installation->public_id)) {
                $installation->public_id = (string) Str::ulid();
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
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
