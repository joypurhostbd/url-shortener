<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

use Modules\System\Data\GitCommitData;
use Modules\System\Data\GitStatusData;

interface GitEngine
{
    public function validateRepositoryUrl(string $url): void;

    public function validateRef(string $ref): void;

    /**
     * @return array<string, string>
     */
    public function buildSshEnv(?string $privateKeyPath): array;

    public function testConnection(string $repositoryUrl, ?string $privateKeyPath = null): bool;

    public function status(string $workspacePath, ?string $remoteBranch = null, ?string $privateKeyPath = null): GitStatusData;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function fetch(string $workspacePath, ?string $privateKeyPath = null, ?callable $onOutput = null): void;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function cloneBranch(
        string $repositoryUrl,
        string $targetPath,
        string $branch,
        ?int $depth = 1,
        ?string $privateKeyPath = null,
        ?callable $onOutput = null,
    ): void;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function checkoutBranch(string $workspacePath, string $branch, ?callable $onOutput = null): void;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function fastForward(string $workspacePath, string $branch, ?callable $onOutput = null): void;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function resetHard(string $workspacePath, string $ref, ?callable $onOutput = null): void;

    /**
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function checkoutRef(string $workspacePath, string $ref, ?callable $onOutput = null): void;

    public function isWorkingTreeClean(string $workspacePath): bool;

    public function headCommit(string $workspacePath, string $ref = 'HEAD'): GitCommitData;
}
