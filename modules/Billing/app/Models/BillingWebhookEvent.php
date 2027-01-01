<?php

declare(strict_types=1);

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $gateway
 * @property string $event_id
 * @property string|null $event_type
 * @property string $status
 * @property array<string, mixed>|null $payload
 * @property string|null $error_message
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('billing_webhook_events')]
#[Fillable([
    'gateway',
    'event_id',
    'event_type',
    'status',
    'payload',
    'error_message',
    'processed_at',
])]
class BillingWebhookEvent extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'received',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
