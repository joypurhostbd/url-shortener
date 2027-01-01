<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Contracts\GitEngine;
use Modules\System\Services\GitSettings;

final class GitStatusCommand extends Command
{
    protected $signature = 'system:git-status {--fetch : Fetch remote refs before calculating behind count}';

    protected $description = 'Inspect local Git repository branch, commit, cleanliness, and deployment configuration.';

    public function handle(GitEngine $git, GitSettings $settings): int
    {
        $workspace = $settings->activeWorkspacePath();
        $branch = $settings->branch();

        if ((bool) $this->option('fetch') && (is_dir($workspace.DIRECTORY_SEPARATOR.'.git') || is_file($workspace.DIRECTORY_SEPARATOR.'.git'))) {
            try {
                $git->fetch($workspace, $settings->sshPrivateKeyPath());
            } catch (\Throwable $e) {
                $this->warn('Remote fetch skipped/failed: '.$e->getMessage());
            }
        }

        $status = $git->status($workspace, $branch, $settings->sshPrivateKeyPath());

        $this->table(
            ['Property', 'Value'],
            [
                ['Git Enabled', $settings->isEnabled() ? 'Yes' : 'No (fail-closed)'],
                ['Strategy', $settings->strategy()->label()],
                ['Deployment Root', $settings->basePath()],
                ['Active Workspace', $workspace],
                ['Git Repo', $status->isGitRepository ? 'Yes' : 'No'],
                ['Current Branch', $status->branch],
                ['HEAD Commit', $status->shortHash.' — '.$status->commitMessage],
                ['Commit Author', $status->commitAuthor],
                ['Working Tree', $status->isDirty ? "Dirty ({$status->dirtyFileCount} modified files)" : 'Clean'],
                ['Behind origin/'.$branch, $status->behindCount !== null ? (string) $status->behindCount : 'Unknown'],
            ],
        );

        return self::SUCCESS;
    }
}
