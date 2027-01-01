<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $period_ym
 * @property int $credits_used
 * @property int $credits_limit
 */
#[Table('ai_credit_ledgers')]
#[Fillable(['user_id', 'workspace_id', 'period_ym', 'credits_used', 'credits_limit'])]
class AiCreditLedger extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'credits_used' => 0,
        'credits_limit' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits_used' => 'integer',
            'credits_limit' => 'integer',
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
