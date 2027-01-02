<?php

declare(strict_types=1);

namespace Modules\Localization\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Localization\Contracts\TranslationManager;

/**
 * @property int $id
 * @property string $language_code
 * @property string $group
 * @property string $key
 * @property string $value
 */
#[Table('translations')]
#[Fillable(['language_code', 'group', 'key', 'value'])]
class Translation extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'group' => 'ui',
    ];

    protected static function booted(): void
    {
        static::saved(static function (self $t): void {
            if (! app()->bound(TranslationManager::class)) {
                return;
            }

            $manager = app(TranslationManager::class);
            $manager->flushCache($t->language_code, $t->group);

            $originalLang = $t->getOriginal('language_code');
            $originalGroup = $t->getOriginal('group');
            if (is_string($originalLang) && ($originalLang !== $t->language_code || $originalGroup !== $t->group)) {
                $manager->flushCache($originalLang, is_string($originalGroup) ? $originalGroup : null);
            }
        });

        static::deleted(static function (self $t): void {
            if (app()->bound(TranslationManager::class)) {
                app(TranslationManager::class)->flushCache($t->language_code, $t->group);
            }
        });
    }
}
