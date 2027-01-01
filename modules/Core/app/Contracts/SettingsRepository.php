<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

interface SettingsRepository
{
    /**
     * Retrieve a setting value using dot notation ("group.key").
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Persist a setting value using dot notation ("group.key").
     */
    public function set(string $key, mixed $value, bool $encrypt = false): void;

    /**
     * Remove a setting using dot notation ("group.key").
     */
    public function forget(string $key): void;

    /**
     * Retrieve all settings belonging to a group.
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array;

    /**
     * Invalidate cached settings for a specific group.
     */
    public function flushGroupCache(string $group): void;
}
