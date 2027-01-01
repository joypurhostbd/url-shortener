<?php

declare(strict_types=1);

namespace Modules\System\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\System\Enums\StepStatus;

/**
 * @property int $id
 * @property int $deployment_id
 * @property int $step_order
 * @property string $step_key
 * @property string $step_name
 * @property string $step_type
 * @property StepStatus $status
 * @property int|null $exit_code
 * @property string|null $output_log
 * @property int|null $duration_ms
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SystemGitDeployment $deployment
 */
class SystemGitDeploymentStep extends Model
{
    protected $table = 'system_git_deployment_steps';

    protected $fillable = [
        'deployment_id',
        'step_order',
        'step_key',
        'step_name',
        'step_type',
        'status',
        'exit_code',
        'output_log',
        'duration_ms',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'status' => StepStatus::class,
            'exit_code' => 'integer',
            'duration_ms' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SystemGitDeployment, $this>
     */
    public function deployment(): BelongsTo
    {
        return $this->belongsTo(SystemGitDeployment::class, 'deployment_id');
    }
}
