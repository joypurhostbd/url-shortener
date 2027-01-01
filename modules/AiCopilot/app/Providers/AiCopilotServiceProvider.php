<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\AiCopilot\Services\AiProviderManager;
use Modules\AiCopilot\Services\ClaudeProvider;
use Modules\AiCopilot\Services\GeminiProvider;
use Modules\AiCopilot\Services\OpenAiProvider;
use Modules\Core\Contracts\SettingsRepository;

class AiCopilotServiceProvider extends ServiceProvider
{
    protected string $name = 'AiCopilot';

    protected string $nameLower = 'ai-copilot';

    public function boot(): void
    {
        $configPath = module_path($this->name, 'config/config.php');
        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }

        $viewsPath = module_path($this->name, 'resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $this->nameLower);
        }

        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));
    }

    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(OpenAiProvider::class);
        $this->app->singleton(GeminiProvider::class);
        $this->app->singleton(ClaudeProvider::class);

        $this->app->singleton(AiProviderManager::class, static function ($app): AiProviderManager {
            return new AiProviderManager(
                $app->make(SettingsRepository::class),
                [
                    $app->make(OpenAiProvider::class),
                    $app->make(GeminiProvider::class),
                    $app->make(ClaudeProvider::class),
                ],
            );
        });
    }
}
