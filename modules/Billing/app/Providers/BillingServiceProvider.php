<?php

declare(strict_types=1);

namespace Modules\Billing\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\Subscription;
use Modules\Billing\Policies\InvoicePolicy;
use Modules\Billing\Policies\SubscriptionPolicy;
use Modules\Billing\Services\BankTransferGateway;
use Modules\Billing\Services\BkashGateway;
use Modules\Billing\Services\PaymentGatewayManager;
use Modules\Billing\Services\PayPalGateway;
use Modules\Billing\Services\PlanEntitlementChecker;

class BillingServiceProvider extends ServiceProvider
{
    protected string $name = 'Billing';

    protected string $nameLower = 'billing';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));

        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Subscription::class, SubscriptionPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(EntitlementChecker::class, PlanEntitlementChecker::class);
        $this->app->singleton(PayPalGateway::class);
        $this->app->singleton(BkashGateway::class);
        $this->app->singleton(BankTransferGateway::class);

        $this->app->singleton(PaymentGatewayManager::class, static function ($app): PaymentGatewayManager {
            return new PaymentGatewayManager([
                $app->make(PayPalGateway::class),
                $app->make(BkashGateway::class),
                $app->make(BankTransferGateway::class),
            ]);
        });
    }

    protected function registerConfig(): void
    {
        $configPath = module_path($this->name, 'config/config.php');

        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }
    }

    protected function registerViews(): void
    {
        $sourcePath = module_path($this->name, 'resources/views');

        if (is_dir($sourcePath)) {
            $this->loadViewsFrom($sourcePath, $this->nameLower);
        }
    }
}
