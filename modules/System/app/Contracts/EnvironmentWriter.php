<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

interface EnvironmentWriter
{
    /**
     * Atomically update key-value pairs in the target .env file with newline-injection
     * and symlink protection.
     *
     * @param  array<string, string>  $values
     */
    public function write(string $envPath, array $values): void;
}
