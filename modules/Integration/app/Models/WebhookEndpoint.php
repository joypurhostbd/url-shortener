<?php

declare(strict_types=1);

namespace Modules\Integration\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $workspace_id
 * @property string $name
 * @property string $url
 * @property string $secret_encrypted
 * @property array<int, string> $events
 * @property string $source
 * @property bool $is_active
 * @property int $failure_count
 * @property Carbon|null $last_triggered_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('webhook_endpoints')]
#[Fillable([
    'public_id',
    'user_id',
    'workspace_id',
    'name',
    'url',
    'secret_encrypted',
    'events',
    'source',
    'is_active',
    'failure_count',
    'last_triggered_at',
])]
#[Hidden(['secret_encrypted'])]
class WebhookEndpoint extends Model
{
    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'source' => 'custom',
        'is_active' => true,
        'failure_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $endpoint): void {
            if (empty($endpoint->public_id)) {
                $endpoint->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'failure_count' => 'integer',
            'last_triggered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function decryptedSecret(): string
    {
        return Crypt::decryptString($this->secret_encrypted);
    }
}
