<?php

declare(strict_types=1);

namespace Modules\System\Services;

use InvalidArgumentException;
use Modules\Core\Contracts\SettingsRepository;
use Modules\System\Enums\GitDeployStrategy;

final class GitSettings
{
    public const GROUP = 'system_git';

    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get('system_git.enabled', false);
    }

    public function repositoryUrl(): string
    {
        return trim((string) $this->settings->get('system_git.repository_url', ''));
    }

    public function branch(): string
    {
        $branch = trim((string) $this->settings->get('system_git.branch', 'main'));

        return $branch !== '' ? $branch : 'main';
    }

    public function strategy(): GitDeployStrategy
    {
        $raw = (string) $this->settings->get('system_git.strategy', (string) config('system.git.strategy', GitDeployStrategy::InPlace->value));

        return GitDeployStrategy::tryFrom($raw) ?? GitDeployStrategy::InPlace;
    }

    /**
     * Infrastructure-owned deployment root from .env / config (never overridable via web UI).
     */
    public function basePath(): string
    {
        $configured = trim((string) config('system.git.base_path', ''));

        return $configured !== '' ? $configured : base_path();
    }

    /**
     * Resolve the active Git workspace directory (supports both in_place and atomic_symlink current/).
     */
    public function activeWorkspacePath(): string
    {
        $base = rtrim($this->basePath(), '/\\');

        if ($this->strategy() === GitDeployStrategy::AtomicSymlink) {
            $current = $base.DIRECTORY_SEPARATOR.'current';
            if (is_dir($current)) {
                return realpath($current) ?: $current;
            }

            $marker = $base.DIRECTORY_SEPARATOR.'current.release';
            if (is_file($marker)) {
                $target = trim((string) file_get_contents($marker));
                if ($target !== '' && is_dir($target)) {
                    return realpath($target) ?: $target;
                }
            }
        }

        return $base;
    }

    public function sshPrivateKeyPath(): ?string
    {
        $path = trim((string) $this->settings->get('system_git.ssh_private_key_path', ''));
        if ($path === '') {
            return null;
        }

        $keyDir = realpath((string) config('system.git.key_dir', storage_path('app/private/git-deploy')));
        $realKey = realpath($path);

        if ($keyDir === false || $realKey === false || ! str_starts_with($realKey, $keyDir.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $realKey;
    }

    public function sshPublicKey(): string
    {
        return trim((string) $this->settings->get('system_git.ssh_public_key', ''));
    }

    public function sshFingerprint(): string
    {
        return trim((string) $this->settings->get('system_git.ssh_fingerprint', ''));
    }

    public function webhookSecret(): string
    {
        return trim((string) $this->settings->get('system_git.webhook_secret', ''));
    }

    public function revokeWebhookSecret(): void
    {
        $this->settings->set('system_git.webhook_secret', '', true);
    }

    public function autoDeploy(): bool
    {
        return (bool) $this->settings->get('system_git.auto_deploy', false);
    }

    public function runComposer(): bool
    {
        return (bool) $this->settings->get('system_git.run_composer', true);
    }

    public function runNpmBuild(): bool
    {
        return (bool) $this->settings->get('system_git.run_npm_build', false);
    }

    public function runMigrations(): bool
    {
        return (bool) $this->settings->get('system_git.run_migrations', true);
    }

    public function runOptimize(): bool
    {
        return (bool) $this->settings->get('system_git.run_optimize', true);
    }

    public function runQueueRestart(): bool
    {
        return (bool) $this->settings->get('system_git.run_queue_restart', true);
    }

    public function keepReleases(): int
    {
        return max(2, (int) $this->settings->get('system_git.keep_releases', (int) config('system.git.keep_releases', 5)));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values): void
    {
        if (array_key_exists('ssh_private_key_path', $values)) {
            $candidate = trim((string) $values['ssh_private_key_path']);
            if ($candidate !== '') {
                $keyDir = realpath((string) config('system.git.key_dir', storage_path('app/private/git-deploy')));
                $realKey = realpath($candidate);
                if ($keyDir === false || $realKey === false || ! str_starts_with($realKey, $keyDir.DIRECTORY_SEPARATOR)) {
                    throw new InvalidArgumentException('SSH private key path must reside inside the configured private git-deploy directory.');
                }
                $values['ssh_private_key_path'] = $realKey;
            }
        }

        $plainKeys = [
            'enabled',
            'repository_url',
            'branch',
            'strategy',
            'ssh_private_key_path',
            'ssh_public_key',
            'ssh_fingerprint',
            'auto_deploy',
            'run_composer',
            'run_npm_build',
            'run_migrations',
            'run_optimize',
            'run_queue_restart',
            'keep_releases',
        ];

        foreach ($plainKeys as $key) {
            if (array_key_exists($key, $values)) {
                $this->settings->set("system_git.{$key}", $values[$key], false);
            }
        }

        if (array_key_exists('webhook_secret', $values)) {
            $secret = trim((string) $values['webhook_secret']);
            if ($secret !== '') {
                $this->settings->set('system_git.webhook_secret', $secret, true);
            }
        }
    }
}
