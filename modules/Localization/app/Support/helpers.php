<?php

declare(strict_types=1);

use Modules\Localization\Contracts\TranslationManager;

if (! function_exists('t_ui')) {
    function t_ui(string $key, ?string $default = null): string
    {
        if (! app()->bound(TranslationManager::class)) {
            return $default ?? $key;
        }

        return app(TranslationManager::class)->translate($key, $default);
    }
}
