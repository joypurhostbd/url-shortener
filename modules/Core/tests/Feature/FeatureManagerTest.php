<?php

use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

it('returns default feature states and persists toggles', function (): void {
    $manager = app(FeatureManager::class);

    expect($manager->enabled(Feature::Registration))->toBeTrue()
        ->and($manager->enabled(Feature::PrivateMode))->toBeFalse()
        ->and(feature_enabled(Feature::Api))->toBeTrue();

    $manager->disable(Feature::Registration);
    $manager->enable(Feature::PrivateMode);

    expect($manager->enabled(Feature::Registration))->toBeFalse()
        ->and($manager->enabled(Feature::PrivateMode))->toBeTrue()
        ->and(feature_enabled(Feature::PrivateMode))->toBeTrue();

    $all = $manager->all();

    expect($all[Feature::Registration->value])->toBeFalse()
        ->and($all[Feature::PrivateMode->value])->toBeTrue()
        ->and(count($all))->toBe(count(Feature::cases()));
});
