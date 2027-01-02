<?php

declare(strict_types=1);

namespace Modules\Localization\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Schema;
use Modules\Localization\Contracts\TranslationManager;
use Modules\Localization\Data\LanguageData;
use Modules\Localization\Models\Language;
use Modules\Localization\Models\Translation;

final class CachedTranslationManager implements TranslationManager
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly string $cachePrefix,
        private readonly int $ttlSeconds,
    ) {}

    /**
     * @return list<LanguageData>
     */
    public function activeLanguages(): array
    {
        /** @var list<array<string, mixed>> $cached */
        $cached = $this->cache->remember(
            $this->cachePrefix.'languages:active',
            $this->ttlSeconds,
            static function (): array {
                if (! Schema::hasTable('languages')) {
                    return [];
                }

                return array_values(
                    Language::query()
                        ->where('is_active', true)
                        ->orderByDesc('is_default')
                        ->orderBy('name')
                        ->get()
                        ->map(static fn (Language $l): array => $l->toData()->toArray())
                        ->all(),
                );
            },
        );

        if ($cached === []) {
            return [new LanguageData('en', 'English', 'English', 'ltr', true, true)];
        }

        return array_map(
            static fn (array $row): LanguageData => LanguageData::fromArray($row),
            $cached,
        );
    }

    public function defaultLocale(): string
    {
        foreach ($this->activeLanguages() as $lang) {
            if ($lang->isDefault) {
                return $lang->code;
            }
        }

        return (string) config('app.locale', 'en');
    }

    public function currentDirection(): string
    {
        $locale = app()->getLocale();
        foreach ($this->activeLanguages() as $lang) {
            if ($lang->code === $locale) {
                return $lang->direction;
            }
        }

        return 'ltr';
    }

    public function loadGroup(string $locale, string $group = '*'): array
    {
        $normalizedLocale = strtolower(trim($locale));
        $normalizedGroup = trim($group) !== '' ? trim($group) : '*';

        if ($normalizedLocale === '') {
            return [];
        }

        return $this->groupMap($normalizedLocale, $normalizedGroup);
    }

    public function translate(string $key, ?string $default = null, ?string $locale = null, string $group = 'ui'): string
    {
        $targetLocale = strtolower(trim($locale ?? app()->getLocale()));
        $map = $this->groupMap($targetLocale, $group);

        if (isset($map[$key]) && $map[$key] !== '') {
            return $map[$key];
        }

        $fallback = $this->defaultLocale();
        if ($fallback !== $targetLocale) {
            $fallbackMap = $this->groupMap($fallback, $group);
            if (isset($fallbackMap[$key]) && $fallbackMap[$key] !== '') {
                return $fallbackMap[$key];
            }
        }

        return $default ?? $key;
    }

    /**
     * @return array<string, string>
     */
    public function exportJson(string $languageCode, string $group = 'ui'): array
    {
        return $this->groupMap(strtolower(trim($languageCode)), $group);
    }

    /**
     * @param  array<string, string>  $entries
     */
    public function importJson(string $languageCode, array $entries, string $group = 'ui'): int
    {
        $code = strtolower(trim($languageCode));
        $count = 0;

        foreach ($entries as $key => $value) {
            $k = trim((string) $key);
            if ($k === '') {
                continue;
            }

            Translation::query()->updateOrCreate(
                [
                    'language_code' => $code,
                    'group' => $group,
                    'key' => $k,
                ],
                [
                    'value' => (string) $value,
                ],
            );
            $count++;
        }

        $this->flushCache($code, $group);

        return $count;
    }

    public function flushCache(?string $languageCode = null, ?string $group = null): void
    {
        $codes = [];

        if ($languageCode !== null && trim($languageCode) !== '') {
            $codes[] = strtolower(trim($languageCode));
        } else {
            foreach ($this->activeLanguages() as $lang) {
                $codes[] = strtolower($lang->code);
            }
        }

        $this->cache->forget($this->cachePrefix.'languages:active');

        foreach (array_unique($codes) as $code) {
            $groups = ['ui', '*'];

            if ($group !== null && trim($group) !== '') {
                $groups[] = trim($group);
            } elseif (Schema::hasTable('translations')) {
                $dbGroups = Translation::query()
                    ->where('language_code', $code)
                    ->distinct()
                    ->pluck('group')
                    ->all();

                foreach ($dbGroups as $g) {
                    if (is_string($g) && $g !== '') {
                        $groups[] = $g;
                    }
                }
            }

            foreach (array_unique($groups) as $g) {
                $this->cache->forget($this->cachePrefix.'strings:'.$code.':'.$g);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function groupMap(string $languageCode, string $group): array
    {
        /** @var array<string, string> $map */
        $map = $this->cache->remember(
            $this->cachePrefix.'strings:'.$languageCode.':'.$group,
            $this->ttlSeconds,
            static function () use ($languageCode, $group): array {
                if (! Schema::hasTable('translations')) {
                    return [];
                }

                $rows = Translation::query()
                    ->where('language_code', $languageCode)
                    ->where('group', $group)
                    ->pluck('value', 'key')
                    ->all();

                $out = [];
                foreach ($rows as $k => $v) {
                    $out[(string) $k] = (string) $v;
                }

                return $out;
            },
        );

        return $map;
    }
}
