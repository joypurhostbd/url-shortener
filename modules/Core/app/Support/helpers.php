<?php

declare(strict_types=1);

use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;

if (! function_exists('settings')) {
    /**
     * Retrieve the SettingsRepository instance, or fetch a single setting value.
     */
    function settings(?string $key = null, mixed $default = null): mixed
    {
        /** @var SettingsRepository $repository */
        $repository = app(SettingsRepository::class);

        if ($key === null) {
            return $repository;
        }

        return $repository->get($key, $default);
    }
}

if (! function_exists('feature_enabled')) {
    /**
     * Determine whether a Core feature flag is currently enabled.
     */
    function feature_enabled(Feature $feature): bool
    {
        /** @var FeatureManager $manager */
        $manager = app(FeatureManager::class);

        return $manager->enabled($feature);
    }
}
