<?php

declare(strict_types=1);

namespace Modules\Integration\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Concerns\HasPublicId;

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
    use HasPublicId;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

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
