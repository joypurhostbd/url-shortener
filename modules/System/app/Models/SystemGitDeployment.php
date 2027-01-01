<?php

declare(strict_types=1);

namespace Modules\System\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Enums\GitDeployStrategy;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $triggered_by_user_id
 * @property DeploymentTrigger $trigger_type
 * @property GitDeployStrategy $strategy
 * @property string $branch
 * @property string|null $from_commit
 * @property string|null $to_commit
 * @property string|null $commit_message
 * @property string|null $commit_author
 * @property string|null $release_path
 * @property DeploymentStatus $status
 * @property string|null $failure_message
 * @property int|null $duration_seconds
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, SystemGitDeploymentStep> $steps
 * @property-read User|null $triggeredBy
 */
class SystemGitDeployment extends Model
{
    protected $table = 'system_git_deployments';

    protected $fillable = [
        'public_id',
        'triggered_by_user_id',
        'trigger_type',
        'strategy',
        'branch',
        'from_commit',
        'to_commit',
        'commit_message',
        'commit_author',
        'release_path',
        'status',
        'failure_message',
        'duration_seconds',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_type' => DeploymentTrigger::class,
            'strategy' => GitDeployStrategy::class,
            'status' => DeploymentStatus::class,
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (self $deployment): void {
            if (empty($deployment->public_id)) {
                $deployment->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return HasMany<SystemGitDeploymentStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(SystemGitDeploymentStep::class, 'deployment_id')->orderBy('step_order');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    public function shortToCommit(): string
    {
        return $this->to_commit !== null ? substr($this->to_commit, 0, 8) : '—';
    }

    public function shortFromCommit(): string
    {
        return $this->from_commit !== null ? substr($this->from_commit, 0, 8) : '—';
    }
}
