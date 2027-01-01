<?php

declare(strict_types=1);

namespace Modules\QrCode\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Livewire\QrCodeManager;
use Modules\QrCode\Models\QrCode;
use Modules\QrCode\Policies\QrCodePolicy;
use Modules\QrCode\Services\EndroidQrRenderer;
use Nwidart\Modules\Support\ModuleServiceProvider;

class QrCodeServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'QrCode';

    protected string $nameLower = 'qrcode';

    /**
     * @var list<class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(QrRenderer::class, EndroidQrRenderer::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(QrCode::class, QrCodePolicy::class);

        Livewire::component('qrcode::qr-code-manager', QrCodeManager::class);
    }
}
