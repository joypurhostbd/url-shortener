<?php

declare(strict_types=1);

namespace Modules\Moderation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Moderation\Enums\BlacklistRuleType;

/**
 * Internal persistence model for moderation blacklist rules.
 * External modules must interact via Modules\Moderation\Contracts\UrlSafetyChecker.
 *
 * @property int $id
 * @property string $public_id
 * @property BlacklistRuleType $type
 * @property string $pattern
 * @property string|null $reason
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('blacklist_rules')]
#[Fillable(['type', 'pattern', 'reason', 'is_active'])]
class BlacklistRule extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BlacklistRuleType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $rule): void {
            if (empty($rule->public_id)) {
                $rule->public_id = (string) Str::ulid();
            }
        });

        static::saving(function (self $rule): void {
            $pattern = trim($rule->pattern);

            $rule->pattern = match ($rule->type) {
                BlacklistRuleType::Domain => rtrim(strtolower($pattern), '.'),
                BlacklistRuleType::Tld => ltrim(strtolower($pattern), '.'),
                BlacklistRuleType::Keyword => strtolower($pattern),
                BlacklistRuleType::Regex => $pattern,
            };
        });

        static::saved(static function (): void {
            /** @var UrlSafetyChecker $checker */
            $checker = app(UrlSafetyChecker::class);
            $checker->invalidateCache();
        });

        static::deleted(static function (): void {
            /** @var UrlSafetyChecker $checker */
            $checker = app(UrlSafetyChecker::class);
            $checker->invalidateCache();
        });
    }
}
