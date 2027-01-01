<?php

declare(strict_types=1);

namespace Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Billing\Data\MoneyData;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;

/**
 * @property int $id
 * @property string $public_id
 * @property int $invoice_id
 * @property int $user_id
 * @property PaymentGatewayDriver $gateway
 * @property PaymentStatus $status
 * @property string $currency
 * @property int $amount_minor
 * @property string $idempotency_key
 * @property string|null $gateway_reference
 * @property string|null $bank_reference
 * @property string|null $receipt_path
 * @property array<string, mixed>|null $gateway_payload
 * @property int|null $approved_by_user_id
 * @property Carbon|null $approved_at
 * @property string|null $rejected_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invoice $invoice
 * @property-read User $user
 * @property-read User|null $approver
 */
#[Table('payment_transactions')]
#[Fillable([
    'public_id',
    'invoice_id',
    'user_id',
    'gateway',
    'status',
    'currency',
    'amount_minor',
    'idempotency_key',
    'gateway_reference',
    'bank_reference',
    'receipt_path',
    'gateway_payload',
    'approved_by_user_id',
    'approved_at',
    'rejected_reason',
])]
class PaymentTransaction extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'initiated',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $tx): void {
            if (empty($tx->public_id)) {
                $tx->public_id = (string) Str::ulid();
            }
            if (empty($tx->idempotency_key)) {
                $tx->idempotency_key = (string) Str::ulid();
            }
            $tx->currency = strtoupper($tx->currency);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGatewayDriver::class,
            'status' => PaymentStatus::class,
            'amount_minor' => 'integer',
            'gateway_payload' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function amountMoney(): MoneyData
    {
        return new MoneyData($this->amount_minor, $this->currency);
    }
}
