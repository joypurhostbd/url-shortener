<?php

declare(strict_types=1);

namespace Modules\Core\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Encryption\Encrypter;
use InvalidArgumentException;
use JsonException;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Models\Setting;

final class CachedEloquentSettingsRepository implements SettingsRepository
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly Encrypter $encrypter,
        private readonly string $cachePrefix,
        private readonly int $cacheTtlSeconds,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        [$group, $item] = $this->parseKey($key);
        $values = $this->group($group);

        if (array_key_exists($item, $values)) {
            return $values[$item];
        }

        if ($default !== null) {
            return $default;
        }

        return config("core.settings.defaults.{$group}.{$item}");
    }

    public function set(string $key, mixed $value, bool $encrypt = false): void
    {
        [$group, $item] = $this->parseKey($key);

        $encoded = $this->encodeValue($value, $encrypt);

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $item],
            [
                'value' => $encoded,
                'is_encrypted' => $encrypt,
            ],
        );

        $this->flushGroupCache($group);
    }

    public function forget(string $key): void
    {
        [$group, $item] = $this->parseKey($key);

        Setting::query()
            ->where('group', $group)
            ->where('key', $item)
            ->delete();

        $this->flushGroupCache($group);
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $normalizedGroup = trim($group);

        if ($normalizedGroup === '') {
            throw new InvalidArgumentException('Settings group must not be empty.');
        }

        /** @var array<string, mixed> $resolved */
        $resolved = $this->cache->remember(
            $this->cacheKey($normalizedGroup),
            $this->cacheTtlSeconds,
            function () use ($normalizedGroup): array {
                $rows = Setting::query()
                    ->where('group', $normalizedGroup)
                    ->get(['key', 'value', 'is_encrypted']);

                $result = [];

                foreach ($rows as $row) {
                    $result[$row->key] = $this->decodeValue($row->value, $row->is_encrypted);
                }

                return $result;
            },
        );

        return $resolved;
    }

    public function flushGroupCache(string $group): void
    {
        $this->cache->forget($this->cacheKey(trim($group)));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseKey(string $key): array
    {
        $parts = explode('.', $key, 2);

        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
            throw new InvalidArgumentException(
                "Setting key [{$key}] must use 'group.key' dot notation."
            );
        }

        return [trim($parts[0]), trim($parts[1])];
    }

    private function cacheKey(string $group): string
    {
        return $this->cachePrefix.$group;
    }

    /**
     * @throws JsonException
     */
    private function encodeValue(mixed $value, bool $encrypt): ?string
    {
        if ($value === null) {
            return null;
        }

        $json = json_encode($value, JSON_THROW_ON_ERROR);

        return $encrypt ? $this->encrypter->encryptString($json) : $json;
    }

    /**
     * @throws JsonException
     */
    private function decodeValue(?string $raw, bool $encrypted): mixed
    {
        if ($raw === null) {
            return null;
        }

        $json = $encrypted ? $this->encrypter->decryptString($raw) : $raw;

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
