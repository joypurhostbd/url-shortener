<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;

final class SettingsFeatureManager implements FeatureManager
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function enabled(Feature $feature): bool
    {
        $value = $this->settings->get($feature->settingKey(), $feature->defaultState());

        return (bool) $value;
    }

    public function enable(Feature $feature): void
    {
        $this->settings->set($feature->settingKey(), true);
    }

    public function disable(Feature $feature): void
    {
        $this->settings->set($feature->settingKey(), false);
    }

    /**
     * @return array<string, bool>
     */
    public function all(): array
    {
        $states = [];

        foreach (Feature::cases() as $feature) {
            $states[$feature->value] = $this->enabled($feature);
        }

        return $states;
    }
}
