<?php

declare(strict_types=1);

namespace Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Billing\Data\MoneyData;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;

/**
 * @property int $id
 * @property string $public_id
 * @property string $invoice_number
 * @property int $user_id
 * @property int|null $workspace_id
 * @property int|null $subscription_id
 * @property int $plan_id
 * @property BillingCycle $billing_cycle
 * @property string $currency
 * @property int $subtotal_minor
 * @property int $tax_minor
 * @property int $total_minor
 * @property InvoiceStatus $status
 * @property PaymentGatewayDriver $gateway
 * @property Carbon|null $due_at
 * @property Carbon|null $paid_at
 * @property string|null $notes
 * @property array<string, mixed>|null $billing_snapshot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Plan $plan
 * @property-read User $user
 * @property-read Subscription|null $subscription
 */
#[Table('invoices')]
#[Fillable([
    'public_id',
    'invoice_number',
    'user_id',
    'workspace_id',
    'subscription_id',
    'plan_id',
    'billing_cycle',
    'currency',
    'subtotal_minor',
    'tax_minor',
    'total_minor',
    'status',
    'gateway',
    'due_at',
    'paid_at',
    'notes',
    'billing_snapshot',
])]
class Invoice extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'subtotal_minor' => 0,
        'tax_minor' => 0,
        'total_minor' => 0,
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $invoice): void {
            if (empty($invoice->public_id)) {
                $invoice->public_id = (string) Str::ulid();
            }
            $invoice->currency = strtoupper($invoice->currency);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_cycle' => BillingCycle::class,
            'subtotal_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'status' => InvoiceStatus::class,
            'gateway' => PaymentGatewayDriver::class,
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'billing_snapshot' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return HasMany<PaymentTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function totalMoney(): MoneyData
    {
        return new MoneyData($this->total_minor, $this->currency);
    }

    public function subtotalMoney(): MoneyData
    {
        return new MoneyData($this->subtotal_minor, $this->currency);
    }

    public function taxMoney(): MoneyData
    {
        return new MoneyData($this->tax_minor, $this->currency);
    }
}
