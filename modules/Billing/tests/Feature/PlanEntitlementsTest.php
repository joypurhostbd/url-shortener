<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Data\MoneyData;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Domain\Actions\AddCustomDomainAction;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(SystemDomainSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('performs exact integer minor-unit money math and basis-point tax calculation', function (): void {
    $subtotal = new MoneyData(99900, 'BDT');
    $tax = $subtotal->percentageBps(1500); // 15% VAT
    $total = $subtotal->add($tax);

    expect($subtotal->toMajorDecimalString())->toBe('999.00')
        ->and($subtotal->format())->toBe('৳999.00')
        ->and($tax->minorUnits)->toBe(14985)
        ->and($total->minorUnits)->toBe(114885)
        ->and($total->format())->toBe('৳1,148.85');
});

it('enforces plan quotas and feature gates on Free plan and unlocks them on Pro upgrade', function (): void {
    $user = User::factory()->create();
    $user->assignRole(RoleName::User->value);

    // Tighten Free plan link limit to 2 for deterministic quota check
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $limits = $freePlan->limits ?? [];
    $limits[PlanQuota::Links->value] = 2;
    $freePlan->update(['limits' => $limits]);

    $linkCreator = app(CreateShortLinkAction::class);

    $linkCreator->execute(new CreateLinkData('https://example.org/one', $user->id, customSlug: 'quota-1'));
    $linkCreator->execute(new CreateLinkData('https://example.org/two', $user->id, customSlug: 'quota-2'));

    // 3rd link blocked by Free plan quota
    expect(fn () => $linkCreator->execute(new CreateLinkData('https://example.org/three', $user->id, customSlug: 'quota-3')))
        ->toThrow(ValidationException::class);

    // Custom domain feature blocked on Free plan
    expect(fn () => app(AddCustomDomainAction::class)->execute($user, 'go.freeuser.example'))
        ->toThrow(ValidationException::class);

    // Activate Pro plan subscription for user
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();
    Subscription::query()->create([
        'user_id' => $user->id,
        'plan_id' => $proPlan->id,
        'billing_cycle' => BillingCycle::Monthly,
        'status' => SubscriptionStatus::Active,
        'gateway' => 'bank_transfer',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);

    // Now both 3rd link and custom domain succeed
    $thirdLink = $linkCreator->execute(new CreateLinkData('https://example.org/three', $user->id, customSlug: 'quota-3'));
    expect($thirdLink->slug)->toBe('quota-3');

    $domain = app(AddCustomDomainAction::class)->execute($user, 'go.prouser.example');
    expect($domain->host)->toBe('go.prouser.example');
});

it('allows super-admin users to bypass plan quota ceilings', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $domain = app(AddCustomDomainAction::class)->execute($admin, 'go.admin-domain.example');
    expect($domain->host)->toBe('go.admin-domain.example');
});
