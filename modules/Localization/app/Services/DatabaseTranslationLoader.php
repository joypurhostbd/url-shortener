<?php

declare(strict_types=1);

namespace Modules\Localization\Services;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Loader;
use Modules\Localization\Contracts\TranslationManager;

/**
 * Decorates Laravel's default translation loader so that native __(), trans(),
 * and @lang() calls overlay cached DB translations from Modules\Localization
 * as a single source of truth, while preserving all framework/vendor translations.
 */
final class DatabaseTranslationLoader implements Loader
{
    private bool $loading = false;

    public function __construct(
        private readonly Loader $inner,
        private readonly Application $app,
    ) {}

    /**
     * @param  string  $locale
     * @param  string  $group
     * @param  string|null  $namespace
     * @return array<mixed>
     */
    public function load($locale, $group, $namespace = null): array
    {
        $base = $this->inner->load($locale, $group, $namespace);

        if ($this->loading || ($namespace !== null && $namespace !== '*')) {
            return $base;
        }

        if (! $this->app->bound(TranslationManager::class)) {
            return $base;
        }

        $this->loading = true;

        try {
            /** @var TranslationManager $manager */
            $manager = $this->app->make(TranslationManager::class);
            $dbLines = array_filter(
                $manager->loadGroup((string) $locale, (string) $group),
                static fn (string $value): bool => $value !== '',
            );

            return $dbLines !== [] ? array_replace($base, $dbLines) : $base;
        } catch (\Throwable) {
            return $base;
        } finally {
            $this->loading = false;
        }
    }

    /**
     * @param  string  $namespace
     * @param  string  $hint
     */
    public function addNamespace($namespace, $hint): void
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    /**
     * @param  string  $path
     */
    public function addJsonPath($path): void
    {
        $this->inner->addJsonPath($path);
    }

    /**
     * @return array<string, string>
     */
    public function namespaces(): array
    {
        return $this->inner->namespaces();
    }
}
