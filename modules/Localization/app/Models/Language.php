<?php

declare(strict_types=1);

namespace Modules\Localization\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Localization\Contracts\TranslationManager;
use Modules\Localization\Data\LanguageData;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $native_name
 * @property string $direction
 * @property bool $is_default
 * @property bool $is_active
 */
#[Table('languages')]
#[Fillable(['code', 'name', 'native_name', 'direction', 'is_default', 'is_active'])]
class Language extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'direction' => 'ltr',
        'is_default' => false,
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $lang): void {
            $lang->code = strtolower(trim($lang->code));
        });

        static::saved(static function (self $lang): void {
            if ($lang->is_default) {
                self::query()->whereKeyNot($lang->id)->where('is_default', true)->update(['is_default' => false]);
            }
            if (app()->bound(TranslationManager::class)) {
                app(TranslationManager::class)->flushCache($lang->code);
            }
        });

        static::deleted(static function (self $lang): void {
            if (app()->bound(TranslationManager::class)) {
                app(TranslationManager::class)->flushCache($lang->code);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function toData(): LanguageData
    {
        return new LanguageData(
            code: $this->code,
            name: $this->name,
            nativeName: $this->native_name,
            direction: $this->direction,
            isDefault: $this->is_default,
            isActive: $this->is_active,
        );
    }
}
