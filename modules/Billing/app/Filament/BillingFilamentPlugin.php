<?php

declare(strict_types=1);

namespace Modules\Billing\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Billing\Filament\Pages\ManageBillingSettings;
use Modules\Billing\Filament\Resources\Invoices\InvoiceResource;
use Modules\Billing\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use Modules\Billing\Filament\Resources\Plans\PlanResource;
use Modules\Billing\Filament\Resources\Subscriptions\SubscriptionResource;

class BillingFilamentPlugin implements Plugin
{
    public function getId(): string
    {
        return 'billing';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                PlanResource::class,
                SubscriptionResource::class,
                InvoiceResource::class,
                PaymentTransactionResource::class,
            ])
            ->pages([
                ManageBillingSettings::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}
