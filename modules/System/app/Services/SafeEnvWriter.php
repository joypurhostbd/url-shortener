<?php

declare(strict_types=1);

namespace Modules\System\Services;

use InvalidArgumentException;
use Modules\System\Contracts\EnvironmentWriter;
use RuntimeException;

final class SafeEnvWriter implements EnvironmentWriter
{
    /**
     * @param  array<string, string>  $values
     */
    public function write(string $envPath, array $values): void
    {
        if (is_link($envPath)) {
            throw new RuntimeException('Refusing to write to a symlinked .env file.');
        }

        $backupPath = $envPath.'.bak';
        if (is_link($backupPath)) {
            throw new RuntimeException('Refusing to overwrite a symlinked .env.bak file.');
        }

        $dir = dirname($envPath);
        if (! is_dir($dir) || ! is_writable($dir)) {
            throw new RuntimeException("Environment directory is not writable: {$dir}");
        }

        /** @var list<string> $allowedKeys */
        $allowedKeys = (array) config('system.installer.allowed_env_keys', [
            'APP_NAME',
            'APP_URL',
            'APP_VERSION',
        ]);

        $content = is_file($envPath) ? (string) file_get_contents($envPath) : '';

        foreach ($values as $rawKey => $rawValue) {
            $key = trim((string) $rawKey);
            if (preg_match('/^[A-Z0-9_]{1,64}$/', $key) !== 1) {
                throw new InvalidArgumentException("Invalid environment variable key: {$key}");
            }

            if (! in_array($key, $allowedKeys, true)) {
                throw new InvalidArgumentException("Environment key [{$key}] is not in the permitted installer whitelist.");
            }

            $valueStr = (string) $rawValue;
            if (str_contains($valueStr, "\r") || str_contains($valueStr, "\n") || str_contains($valueStr, "\0")) {
                throw new InvalidArgumentException("Environment value for [{$key}] must not contain newline or null bytes.");
            }

            $formatted = $this->formatValue($valueStr);

            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            $replacement = $key.'='.$formatted;

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $replacement), $content, 1);
            } else {
                $content = rtrim($content, "\r\n").($content !== '' ? "\n" : '').$replacement."\n";
            }
        }

        if (is_file($envPath)) {
            if (! copy($envPath, $backupPath)) {
                throw new RuntimeException('Failed to create .env.bak backup before modifying .env.');
            }
            @chmod($backupPath, 0600);
        }

        $tmp = $envPath.'.tmp.'.bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $content, LOCK_EX) === false) {
            throw new RuntimeException('Failed to write temporary .env file.');
        }

        @chmod($tmp, 0600);

        if (! rename($tmp, $envPath)) {
            @unlink($tmp);
            throw new RuntimeException('Failed to atomically replace .env file.');
        }
    }

    private function formatValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_.:\/@-]+$/', $value) === 1) {
            return $value;
        }

        $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value);

        return '"'.$escaped.'"';
    }
}
