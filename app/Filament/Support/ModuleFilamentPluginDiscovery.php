<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Contracts\Plugin;
use Nwidart\Modules\Facades\Module;

final class ModuleFilamentPluginDiscovery
{
    /**
     * Discover Filament plugins exposed by enabled modular-monolith modules.
     *
     * Convention: Modules\{Name}\Filament\{Name}FilamentPlugin implementing Filament\Contracts\Plugin.
     *
     * @return list<Plugin>
     */
    public static function discover(): array
    {
        $plugins = [];
        $namespace = trim((string) config('modules.namespace', 'Modules'), '\\');

        foreach (Module::allEnabled() as $module) {
            $studly = $module->getStudlyName();
            $candidate = "{$namespace}\\{$studly}\\Filament\\{$studly}FilamentPlugin";

            if (class_exists($candidate) && is_subclass_of($candidate, Plugin::class)) {
                $plugins[] = app()->make($candidate);
            }
        }

        return $plugins;
    }
}
