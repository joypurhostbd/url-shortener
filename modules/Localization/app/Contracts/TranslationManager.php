<?php

declare(strict_types=1);

namespace Modules\Localization\Contracts;

use Modules\Localization\Data\LanguageData;

interface TranslationManager
{
    /**
     * @return list<LanguageData>
     */
    public function activeLanguages(): array;

    public function defaultLocale(): string;

    public function currentDirection(): string;

    public function translate(string $key, ?string $default = null, ?string $locale = null, string $group = 'ui'): string;

    /**
     * @return array<string, string>
     */
    public function exportJson(string $languageCode, string $group = 'ui'): array;

    /**
     * @param  array<string, string>  $entries
     */
    public function importJson(string $languageCode, array $entries, string $group = 'ui'): int;

    public function flushCache(?string $languageCode = null): void;
}
