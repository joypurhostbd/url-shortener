<?php

declare(strict_types=1);

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use Modules\Core\Models\Setting;

class CoreSettingsSeeder extends Seeder
{
    public function run(SettingsRepository $settings): void
    {
        /** @var array<string, array<string, mixed>> $defaults */
        $defaults = (array) config('core.settings.defaults', []);

        foreach ($defaults as $group => $items) {
            foreach ($items as $key => $value) {
                if (! Setting::query()->where('group', $group)->where('key', $key)->exists()) {
                    $settings->set("{$group}.{$key}", $value);
                }
            }
        }

        foreach (Feature::cases() as $feature) {
            if (! Setting::query()->where('group', 'features')->where('key', $feature->value)->exists()) {
                $settings->set($feature->settingKey(), $feature->defaultState());
            }
        }
    }
}
