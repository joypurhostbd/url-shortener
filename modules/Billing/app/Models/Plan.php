<?php

declare(strict_types=1);

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Billing\Data\MoneyData;
use Modules\Billing\Data\PlanData;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\PaymentGatewayDriver;

/**
 * @property int $id
 * @property string $public_id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property string $currency
 * @property int $price_monthly_minor
 * @property int $price_yearly_minor
 * @property int|null $price_monthly_usd_minor
 * @property int|null $price_yearly_usd_minor
 * @property int $trial_days
 * @property bool $is_default
 * @property bool $is_featured
 * @property bool $is_active
 * @property int $sort_order
 * @property array<string, int|null>|null $limits
 * @property array<string, bool>|null $features
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Table('plans')]
#[Fillable([
    'public_id',
    'slug',
    'name',
    'description',
    'currency',
    'price_monthly_minor',
    'price_yearly_minor',
    'price_monthly_usd_minor',
    'price_yearly_usd_minor',
    'trial_days',
    'is_default',
    'is_featured',
    'is_active',
    'sort_order',
    'limits',
    'features',
])]
class Plan extends Model
{
    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'currency' => 'BDT',
        'price_monthly_minor' => 0,
        'price_yearly_minor' => 0,
        'trial_days' => 0,
        'is_default' => false,
        'is_featured' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $plan): void {
            if (empty($plan->public_id)) {
                $plan->public_id = (string) Str::ulid();
            }
            $plan->currency = strtoupper($plan->currency);
        });

        static::saved(static function (self $plan): void {
            if ($plan->is_default) {
                self::query()
                    ->whereKeyNot($plan->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_monthly_minor' => 'integer',
            'price_yearly_minor' => 'integer',
            'price_monthly_usd_minor' => 'integer',
            'price_yearly_usd_minor' => 'integer',
            'trial_days' => 'integer',
            'is_default' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'limits' => 'array',
            'features' => 'array',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceFor(BillingCycle $cycle, ?PaymentGatewayDriver $gateway = null): MoneyData
    {
        if ($gateway === PaymentGatewayDriver::PayPal) {
            $usdMinor = $cycle === BillingCycle::Yearly
                ? $this->price_yearly_usd_minor
                : $this->price_monthly_usd_minor;

            if ($usdMinor !== null) {
                return new MoneyData($usdMinor, 'USD');
            }
        }

        $minor = $cycle === BillingCycle::Yearly
            ? $this->price_yearly_minor
            : $this->price_monthly_minor;

        return new MoneyData($minor, $this->currency);
    }

    public function toData(): PlanData
    {
        return new PlanData(
            id: $this->id,
            publicId: $this->public_id,
            slug: $this->slug,
            name: $this->name,
            description: $this->description,
            currency: $this->currency,
            priceMonthlyMinor: $this->price_monthly_minor,
            priceYearlyMinor: $this->price_yearly_minor,
            priceMonthlyUsdMinor: $this->price_monthly_usd_minor,
            priceYearlyUsdMinor: $this->price_yearly_usd_minor,
            trialDays: $this->trial_days,
            isDefault: $this->is_default,
            isFeatured: $this->is_featured,
            isActive: $this->is_active,
            limits: $this->limits ?? [],
            features: $this->features ?? [],
        );
    }
}
