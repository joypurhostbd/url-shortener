<?php

declare(strict_types=1);

namespace Modules\QrCode\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Enums\AnalyticsSubjectType;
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

        $this->app->make(SubjectAuthorizer::class)->register(
            AnalyticsSubjectType::QrCode,
            static function (User $user, int $subjectId): bool {
                $qrCode = QrCode::query()->find($subjectId);

                return $qrCode instanceof QrCode && Gate::forUser($user)->allows('view', $qrCode);
            },
        );

        Livewire::component('qrcode::qr-code-manager', QrCodeManager::class);
    }
}
