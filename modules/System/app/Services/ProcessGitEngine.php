<?php

declare(strict_types=1);

namespace Modules\System\Services;

use InvalidArgumentException;
use Modules\System\Contracts\GitEngine;
use Modules\System\Contracts\ProcessRunner;
use Modules\System\Data\GitCommitData;
use Modules\System\Data\GitStatusData;
use RuntimeException;

final class ProcessGitEngine implements GitEngine
{
    public function __construct(
        private readonly ProcessRunner $runner,
    ) {}

    public function validateRepositoryUrl(string $url): void
    {
        $trimmed = trim($url);
        if ($trimmed === '' || $trimmed !== $url || str_starts_with($trimmed, '-') || preg_match('/[\r\n\0\s]/', $trimmed) === 1 || str_contains($trimmed, '..')) {
            throw new InvalidArgumentException('Invalid Git repository URL.');
        }

        // Permit local filesystem bare repos strictly in automated testing
        if (app()->environment('testing') && is_dir($trimmed)) {
            return;
        }

        $host = '';
        $port = null;

        if (preg_match('#^https://([A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?)(?::(\d{1,5}))?/[A-Za-z0-9._/@-]+$#', $trimmed, $m) === 1) {
            $host = strtolower($m[1]);
            $port = isset($m[2]) ? (int) $m[2] : 443;
        } elseif (preg_match('#^ssh://([A-Za-z0-9][A-Za-z0-9._-]*)@([A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?)(?::(\d{1,5}))?/[A-Za-z0-9._/@-]+$#', $trimmed, $m) === 1) {
            $host = strtolower($m[2]);
            $port = isset($m[3]) ? (int) $m[3] : 22;
        } elseif (preg_match('#^([A-Za-z0-9][A-Za-z0-9._-]*)@([A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?):([A-Za-z0-9._/-]+)$#', $trimmed, $m) === 1) {
            $host = strtolower($m[2]);
            $port = 22;
        } else {
            throw new InvalidArgumentException('Repository URL must be a valid HTTPS or SSH Git URL.');
        }

        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Repository URL port is out of valid TCP range.');
        }

        // Block private/loopback/link-local literal IPs and localhost
        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            throw new InvalidArgumentException('Repository URL cannot target localhost.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new InvalidArgumentException('Repository URL cannot target a private or reserved IP address.');
        }

        /** @var list<string> $allowedHosts */
        $allowedHosts = (array) config('system.git.allowed_hosts', []);
        if ($allowedHosts !== [] && ! in_array($host, $allowedHosts, true)) {
            throw new InvalidArgumentException("Repository host [{$host}] is not permitted by SYSTEM_GIT_ALLOWED_HOSTS.");
        }

        // Independently reject IPv4 (A) and IPv6 (AAAA) DNS records resolving to private/reserved IPs
        $resolvedIps = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip']) && is_string($record['ip'])) {
                    $resolvedIps[] = $record['ip'];
                }
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $resolvedIps[] = $record['ipv6'];
                }
            }
        }
        if ($resolvedIps === []) {
            $ipv4 = @gethostbynamel($host);
            if (is_array($ipv4)) {
                $resolvedIps = $ipv4;
            }
        }

        foreach (array_unique($resolvedIps) as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException("Repository host [{$host}] resolves to a private or reserved IP address.");
            }
        }
    }

    public function validateRef(string $ref): void
    {
        $trimmed = trim($ref);
        if (
            $trimmed === ''
            || $trimmed !== $ref
            || str_starts_with($trimmed, '-')
            || str_contains($trimmed, '..')
            || str_contains($trimmed, '@{')
            || preg_match('/^[A-Za-z0-9._\/-]{1,120}$/', $trimmed) !== 1
        ) {
            throw new InvalidArgumentException("Invalid Git ref or branch name: {$ref}");
        }
    }

    /**
     * @return array<string, string>
     */
    public function buildSshEnv(?string $privateKeyPath): array
    {
        $keyDir = (string) config('system.git.key_dir', storage_path('app/private/git-deploy'));
        if (! is_dir($keyDir)) {
            @mkdir($keyDir, 0700, true);
        }

        $knownHosts = str_replace('\\', '/', $keyDir.DIRECTORY_SEPARATOR.'known_hosts');
        $sshParts = [
            'ssh',
            '-o BatchMode=yes',
            '-o StrictHostKeyChecking=accept-new',
            '-o UserKnownHostsFile='.$this->posixSingleQuote($knownHosts),
        ];

        if ($privateKeyPath !== null && trim($privateKeyPath) !== '') {
            $realKeyDir = realpath($keyDir);
            $realKey = realpath($privateKeyPath);
            if ($realKeyDir !== false && $realKey !== false && is_file($realKey) && str_starts_with($realKey, $realKeyDir.DIRECTORY_SEPARATOR)) {
                $normalizedKey = str_replace('\\', '/', $realKey);
                $sshParts[] = '-i '.$this->posixSingleQuote($normalizedKey);
                $sshParts[] = '-o IdentitiesOnly=yes';
            }
        }

        return [
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_SSH_COMMAND' => implode(' ', $sshParts),
        ];
    }

    public function testConnection(string $repositoryUrl, ?string $privateKeyPath = null): bool
    {
        $this->validateRepositoryUrl($repositoryUrl);

        $command = array_merge($this->hardenedGitPrefix(), ['ls-remote', '--heads', '--', $repositoryUrl]);

        $result = $this->runner->run(
            command: $command,
            cwd: null,
            env: $this->buildSshEnv($privateKeyPath),
            timeout: 30,
        );

        return $result->isSuccessful();
    }

    public function status(string $workspacePath, ?string $remoteBranch = null, ?string $privateKeyPath = null): GitStatusData
    {
        if (! is_dir($workspacePath) || (! is_dir($workspacePath.DIRECTORY_SEPARATOR.'.git') && ! is_file($workspacePath.DIRECTORY_SEPARATOR.'.git'))) {
            return new GitStatusData(
                isGitRepository: false,
                branch: 'none',
                commitHash: '',
                shortHash: '—',
                commitMessage: 'Not a Git repository',
                commitAuthor: '—',
                isDirty: false,
                dirtyFileCount: 0,
                behindCount: null,
            );
        }

        try {
            $branchResult = $this->runner->run(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], $workspacePath, null, 10);
            $branch = $branchResult->isSuccessful() ? trim($branchResult->output) : 'HEAD';

            $commit = $this->headCommit($workspacePath);
        } catch (\Throwable $e) {
            return new GitStatusData(
                isGitRepository: true,
                branch: 'unborn',
                commitHash: '',
                shortHash: '—',
                commitMessage: mb_substr($e->getMessage(), 0, 180),
                commitAuthor: '—',
                isDirty: false,
                dirtyFileCount: 0,
                behindCount: null,
            );
        }

        $porcelain = $this->runner->run(['git', 'status', '--porcelain'], $workspacePath, null, 15);
        $dirtyLines = $porcelain->isSuccessful()
            ? array_values(array_filter(preg_split('/\r?\n/', trim($porcelain->output)) ?: [], static fn (string $l): bool => $l !== ''))
            : [];

        $behindCount = null;
        if ($remoteBranch !== null && trim($remoteBranch) !== '') {
            $cleanBranch = trim($remoteBranch);
            $this->validateRef($cleanBranch);
            $revList = $this->runner->run(
                ['git', 'rev-list', '--count', "HEAD..origin/{$cleanBranch}"],
                $workspacePath,
                $this->buildSshEnv($privateKeyPath),
                15,
            );
            if ($revList->isSuccessful() && is_numeric(trim($revList->output))) {
                $behindCount = (int) trim($revList->output);
            }
        }

        return new GitStatusData(
            isGitRepository: true,
            branch: $branch,
            commitHash: $commit->hash,
            shortHash: $commit->shortHash,
            commitMessage: $commit->message,
            commitAuthor: $commit->authorName,
            isDirty: $dirtyLines !== [],
            dirtyFileCount: count($dirtyLines),
            behindCount: $behindCount,
        );
    }

    public function fetch(string $workspacePath, ?string $privateKeyPath = null, ?callable $onOutput = null): void
    {
        $command = array_merge($this->hardenedGitPrefix(), ['fetch', '--all', '--tags', '--prune']);

        $result = $this->runner->run(
            command: $command,
            cwd: $workspacePath,
            env: $this->buildSshEnv($privateKeyPath),
            timeout: 180,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException('Git fetch failed: '.$result->combinedOutput());
        }
    }

    public function cloneBranch(
        string $repositoryUrl,
        string $targetPath,
        string $branch,
        ?int $depth = 1,
        ?string $privateKeyPath = null,
        ?callable $onOutput = null,
    ): void {
        $this->validateRepositoryUrl($repositoryUrl);
        $this->validateRef($branch);

        $command = array_merge($this->hardenedGitPrefix(), ['clone', '--branch', $branch, '--single-branch']);
        if ($depth !== null && $depth > 0) {
            $command[] = '--depth';
            $command[] = (string) $depth;
        }
        $command[] = '--';
        $command[] = $repositoryUrl;
        $command[] = $targetPath;

        $result = $this->runner->run(
            command: $command,
            cwd: null,
            env: $this->buildSshEnv($privateKeyPath),
            timeout: 300,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException('Git clone failed: '.$result->combinedOutput());
        }
    }

    public function checkoutBranch(string $workspacePath, string $branch, ?callable $onOutput = null): void
    {
        $this->validateRef($branch);

        $result = $this->runner->run(
            command: ['git', 'checkout', '--quiet', '-B', $branch],
            cwd: $workspacePath,
            env: ['GIT_TERMINAL_PROMPT' => '0'],
            timeout: 60,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException("Git checkout branch [{$branch}] failed: ".$result->combinedOutput());
        }
    }

    public function fastForward(string $workspacePath, string $branch, ?callable $onOutput = null): void
    {
        $this->validateRef($branch);

        $result = $this->runner->run(
            command: ['git', 'merge', '--ff-only', "origin/{$branch}"],
            cwd: $workspacePath,
            env: ['GIT_TERMINAL_PROMPT' => '0'],
            timeout: 120,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException("Git fast-forward merge failed for origin/{$branch}: ".$result->combinedOutput());
        }
    }

    public function resetHard(string $workspacePath, string $ref, ?callable $onOutput = null): void
    {
        $this->validateRef($ref);

        $result = $this->runner->run(
            command: ['git', 'reset', '--hard', $ref],
            cwd: $workspacePath,
            env: ['GIT_TERMINAL_PROMPT' => '0'],
            timeout: 120,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException("Git reset to [{$ref}] failed: ".$result->combinedOutput());
        }
    }

    public function checkoutRef(string $workspacePath, string $ref, ?callable $onOutput = null): void
    {
        $this->validateRef($ref);

        $result = $this->runner->run(
            command: ['git', 'checkout', '--quiet', $ref],
            cwd: $workspacePath,
            env: ['GIT_TERMINAL_PROMPT' => '0'],
            timeout: 120,
            onOutput: $onOutput,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException("Git checkout failed for ref [{$ref}]: ".$result->combinedOutput());
        }
    }

    public function isWorkingTreeClean(string $workspacePath): bool
    {
        $result = $this->runner->run(['git', 'status', '--porcelain'], $workspacePath, null, 15);
        if (! $result->isSuccessful()) {
            throw new RuntimeException('Unable to inspect Git working tree status: '.$result->combinedOutput());
        }

        return trim($result->output) === '';
    }

    public function headCommit(string $workspacePath, string $ref = 'HEAD'): GitCommitData
    {
        $this->validateRef($ref);

        $result = $this->runner->run(
            command: ['git', 'log', '-1', '--format=%H%x1f%h%x1f%an%x1f%ae%x1f%s%x1f%ci', $ref, '--'],
            cwd: $workspacePath,
            env: null,
            timeout: 15,
        );

        if (! $result->isSuccessful()) {
            throw new RuntimeException("Failed to read Git commit metadata for [{$ref}]: ".$result->combinedOutput());
        }

        $parts = explode("\x1f", trim($result->output));
        if (count($parts) < 6) {
            throw new RuntimeException('Unexpected git log metadata output.');
        }

        return new GitCommitData(
            hash: $parts[0],
            shortHash: $parts[1],
            authorName: $parts[2],
            authorEmail: $parts[3],
            message: $parts[4],
            committedAt: $parts[5],
        );
    }

    /**
     * @return list<string>
     */
    private function hardenedGitPrefix(): array
    {
        $cmd = ['git', '-c', 'http.followRedirects=false'];
        if (! app()->environment('testing')) {
            $cmd[] = '-c';
            $cmd[] = 'protocol.file.allow=never';
        }

        return $cmd;
    }

    private function posixSingleQuote(string $value): string
    {
        return "'".str_replace("'", "'\\''", $value)."'";
    }
}
