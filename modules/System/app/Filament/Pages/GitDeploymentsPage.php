<?php

declare(strict_types=1);

namespace Modules\System\Filament\Pages;

use App\Enums\RoleName;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\System\Actions\RollbackGitDeploymentAction;
use Modules\System\Actions\TriggerGitDeploymentAction;
use Modules\System\Contracts\GitEngine;
use Modules\System\Data\GitStatusData;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\GitSettings;
use Modules\System\Services\SshDeployKeyGenerator;
use UnitEnum;

class GitDeploymentsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Git Deployments';

    protected static ?string $title = 'Universal Git Deployment Manager';

    protected static ?int $navigationSort = 97;

    protected static ?string $slug = 'git-deployments';

    protected string $view = 'system::filament.git-deployments';

    public bool $enabled = false;

    public string $repositoryUrl = '';

    public string $branch = 'main';

    public string $strategy = 'in_place';

    public bool $autoDeploy = false;

    public string $webhookSecret = '';

    public bool $runComposer = true;

    public bool $runNpmBuild = false;

    public bool $runMigrations = true;

    public bool $runOptimize = true;

    public bool $runQueueRestart = true;

    public int $keepReleases = 5;

    public ?int $selectedDeploymentId = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(RoleName::SuperAdmin->value);
    }

    public function mount(GitSettings $settings): void
    {
        $this->authorizeSuperAdmin();

        $this->enabled = $settings->isEnabled();
        $this->repositoryUrl = $settings->repositoryUrl();
        $this->branch = $settings->branch();
        $this->strategy = $settings->strategy()->value;
        $this->autoDeploy = $settings->autoDeploy();
        $this->runComposer = $settings->runComposer();
        $this->runNpmBuild = $settings->runNpmBuild();
        $this->runMigrations = $settings->runMigrations();
        $this->runOptimize = $settings->runOptimize();
        $this->runQueueRestart = $settings->runQueueRestart();
        $this->keepReleases = $settings->keepReleases();

        $latest = SystemGitDeployment::query()->latest('id')->first();
        $this->selectedDeploymentId = $latest?->id;
    }

    public function saveSettings(GitSettings $settings, GitEngine $git): void
    {
        $this->authorizeSuperAdmin();

        try {
            $repo = trim($this->repositoryUrl);
            if ($repo !== '') {
                $git->validateRepositoryUrl($repo);
            }
            $cleanBranch = trim($this->branch);
            $git->validateRef($cleanBranch);

            $strategyEnum = GitDeployStrategy::tryFrom($this->strategy) ?? GitDeployStrategy::InPlace;

            $payload = [
                'enabled' => $this->enabled,
                'repository_url' => $repo,
                'branch' => $cleanBranch,
                'strategy' => $strategyEnum->value,
                'auto_deploy' => $this->autoDeploy,
                'run_composer' => $this->runComposer,
                'run_npm_build' => $this->runNpmBuild,
                'run_migrations' => $this->runMigrations,
                'run_optimize' => $this->runOptimize,
                'run_queue_restart' => $this->runQueueRestart,
                'keep_releases' => max(2, min(20, $this->keepReleases)),
            ];

            if (trim($this->webhookSecret) !== '') {
                $payload['webhook_secret'] = trim($this->webhookSecret);
                $this->webhookSecret = '';
            }

            $settings->save($payload);
            Cache::forget('system:git:ui_status');

            Notification::make()->title('Git deployment settings saved')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Invalid Git configuration')->body($e->getMessage())->danger()->send();
        }
    }

    public function revokeWebhookSecret(GitSettings $settings): void
    {
        $this->authorizeSuperAdmin();

        $settings->revokeWebhookSecret();
        $this->webhookSecret = '';

        Notification::make()->title('Webhook secret revoked')->body('Incoming Git webhooks are now blocked until a new secret is set.')->warning()->send();
    }

    public function generateDeployKey(SshDeployKeyGenerator $generator, GitSettings $settings): void
    {
        $this->authorizeSuperAdmin();

        try {
            $pair = $generator->generate(previousPrivateKeyPath: $settings->sshPrivateKeyPath());
            $settings->save([
                'ssh_private_key_path' => $pair->privateKeyPath,
                'ssh_public_key' => $pair->publicKey,
                'ssh_fingerprint' => $pair->fingerprint,
            ]);

            Notification::make()
                ->title('Ed25519 SSH Deploy Key Generated')
                ->body('Copy the public key below into GitHub / GitLab → Repository Settings → Deploy Keys.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Key generation failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function testConnection(GitEngine $git, GitSettings $settings): void
    {
        $this->authorizeSuperAdmin();

        try {
            $repo = trim($this->repositoryUrl) !== '' ? trim($this->repositoryUrl) : $settings->repositoryUrl();
            if ($repo === '') {
                throw new \RuntimeException('Configure a Repository URL first.');
            }

            $ok = $git->testConnection($repo, $settings->sshPrivateKeyPath());
            if ($ok) {
                Notification::make()->title('Git remote connection verified')->success()->send();
            } else {
                Notification::make()->title('Git remote connection failed')->body('Verify deploy key permissions and repository URL.')->danger()->send();
            }
        } catch (\Throwable $e) {
            Notification::make()->title('Connection test error')->body($e->getMessage())->danger()->send();
        }
    }

    public function deployNow(TriggerGitDeploymentAction $trigger): void
    {
        $user = $this->authorizeSuperAdmin();

        try {
            $deployment = $trigger->execute(
                actor: $user,
                trigger: DeploymentTrigger::Manual,
                branch: null,
                sync: false,
            );
            $this->selectedDeploymentId = $deployment->id;
            Cache::forget('system:git:ui_status');

            Notification::make()
                ->title("Deployment [{$deployment->public_id}] queued")
                ->body("Tracking branch {$deployment->branch} via {$deployment->strategy->value}.")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Deployment failed to start')->body($e->getMessage())->danger()->send();
        }
    }

    public function rollbackTo(int $deploymentId, RollbackGitDeploymentAction $rollback): void
    {
        $user = $this->authorizeSuperAdmin();

        $target = SystemGitDeployment::query()->find($deploymentId);
        if ($target === null) {
            Notification::make()->title('Target deployment not found')->warning()->send();

            return;
        }

        try {
            $record = $rollback->execute($user, $target, false, false);
            $this->selectedDeploymentId = $record->id;
            Cache::forget('system:git:ui_status');

            Notification::make()
                ->title("Rollback [{$record->public_id}] queued")
                ->body("Restoring {$target->shortToCommit()}.")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Rollback failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function selectDeployment(int $deploymentId): void
    {
        $this->authorizeSuperAdmin();
        $this->selectedDeploymentId = $deploymentId;
    }

    public function getBasePathProperty(): string
    {
        return app(GitSettings::class)->basePath();
    }

    public function getGitStatusProperty(): GitStatusData
    {
        $settings = app(GitSettings::class);

        // Cache briefly (15s) to prevent spawning repeated git subprocesses during wire:poll.3s
        /** @var array{is_git: bool, branch: string, hash: string, short: string, msg: string, author: string, dirty: bool, dirty_count: int, behind: int|null} $cached */
        $cached = Cache::remember('system:git:ui_status', 15, static function () use ($settings): array {
            $data = app(GitEngine::class)->status(
                $settings->activeWorkspacePath(),
                $settings->branch(),
                $settings->sshPrivateKeyPath(),
            );

            return [
                'is_git' => $data->isGitRepository,
                'branch' => $data->branch,
                'hash' => $data->commitHash,
                'short' => $data->shortHash,
                'msg' => $data->commitMessage,
                'author' => $data->commitAuthor,
                'dirty' => $data->isDirty,
                'dirty_count' => $data->dirtyFileCount,
                'behind' => $data->behindCount,
            ];
        });

        return new GitStatusData(
            isGitRepository: $cached['is_git'],
            branch: $cached['branch'],
            commitHash: $cached['hash'],
            shortHash: $cached['short'],
            commitMessage: $cached['msg'],
            commitAuthor: $cached['author'],
            isDirty: $cached['dirty'],
            dirtyFileCount: $cached['dirty_count'],
            behindCount: $cached['behind'],
        );
    }

    public function getPublicKeyProperty(): string
    {
        return app(GitSettings::class)->sshPublicKey();
    }

    public function getKeyFingerprintProperty(): string
    {
        return app(GitSettings::class)->sshFingerprint();
    }

    public function getHasWebhookSecretProperty(): bool
    {
        return app(GitSettings::class)->webhookSecret() !== '';
    }

    public function getGithubWebhookUrlProperty(): string
    {
        return route('system.git.webhook', ['provider' => 'github']);
    }

    public function getGitlabWebhookUrlProperty(): string
    {
        return route('system.git.webhook', ['provider' => 'gitlab']);
    }

    /**
     * @return Collection<int, SystemGitDeployment>
     */
    public function getRecentDeploymentsProperty(): Collection
    {
        return SystemGitDeployment::query()->with('triggeredBy')->latest('id')->limit(15)->get();
    }

    public function getLatestActiveDeploymentIdProperty(): ?int
    {
        $latest = SystemGitDeployment::query()
            ->where('status', DeploymentStatus::Active)
            ->latest('id')
            ->value('id');

        return is_numeric($latest) ? (int) $latest : null;
    }

    public function getSelectedDeploymentProperty(): ?SystemGitDeployment
    {
        if ($this->selectedDeploymentId === null) {
            return null;
        }

        return SystemGitDeployment::query()->with('steps')->find($this->selectedDeploymentId);
    }

    public function getHasActiveDeploymentProperty(): bool
    {
        return SystemGitDeployment::query()
            ->whereIn('status', [
                DeploymentStatus::Pending->value,
                DeploymentStatus::Queued->value,
                DeploymentStatus::Preparing->value,
                DeploymentStatus::Running->value,
                DeploymentStatus::Activating->value,
            ])
            ->exists();
    }

    private function authorizeSuperAdmin(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasRole(RoleName::SuperAdmin->value), 403);

        return $user;
    }
}
