<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Services;

use Illuminate\Validation\ValidationException;
use Modules\AiCopilot\Contracts\AiTextProvider;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\Core\Contracts\SettingsRepository;

final class AiProviderManager
{
    /** @var array<string, AiTextProvider> */
    private array $providers = [];

    /**
     * @param  iterable<AiTextProvider>  $providers
     */
    public function __construct(
        private readonly SettingsRepository $settings,
        iterable $providers,
    ) {
        foreach ($providers as $provider) {
            $this->providers[$provider->driver()->value] = $provider;
        }
    }

    public function resolve(?AiProviderDriver $preferred = null): AiTextProvider
    {
        $driver = $preferred ?? $this->defaultDriver();
        $provider = $this->providers[$driver->value] ?? null;

        if ($provider === null || ! $provider->isConfigured()) {
            throw ValidationException::withMessages([
                'provider' => "{$driver->label()} API key is not configured. Configure it in Admin -> AI Copilot Settings.",
            ]);
        }

        return $provider;
    }

    public function defaultDriver(): AiProviderDriver
    {
        $raw = (string) $this->settings->get('ai.default_provider', config('ai-copilot.default_provider', 'openai'));

        return AiProviderDriver::tryFrom($raw) ?? AiProviderDriver::OpenAi;
    }

    /**
     * @return list<AiProviderDriver>
     */
    public function configuredDrivers(): array
    {
        $result = [];
        foreach ($this->providers as $provider) {
            if ($provider->isConfigured()) {
                $result[] = $provider->driver();
            }
        }

        return $result;
    }
}
