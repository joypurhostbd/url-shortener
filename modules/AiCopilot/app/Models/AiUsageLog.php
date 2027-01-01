<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property AiFeature $feature
 * @property AiProviderDriver $provider
 * @property string $model
 * @property int $credits_cost
 * @property string $prompt_summary
 * @property array<string, mixed>|null $response_json
 * @property int $duration_ms
 * @property Carbon $created_at
 */
#[Table('ai_usage_logs')]
#[Fillable([
    'public_id',
    'user_id',
    'workspace_id',
    'feature',
    'provider',
    'model',
    'credits_cost',
    'prompt_summary',
    'response_json',
    'duration_ms',
    'created_at',
])]
class AiUsageLog extends Model
{
    public $timestamps = false;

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
            'feature' => AiFeature::class,
            'provider' => AiProviderDriver::class,
            'credits_cost' => 'integer',
            'response_json' => 'array',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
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
