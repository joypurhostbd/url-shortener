<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Actions\TriggerGitDeploymentAction;
use Modules\System\Enums\DeploymentTrigger;

final class GitDeployCommand extends Command
{
    protected $signature = 'system:git-deploy
        {--branch= : Override configured Git branch}
        {--sync : Run deployment synchronously instead of dispatching to queue}';

    protected $description = 'Trigger a hardened Git deployment using the configured strategy (in_place or atomic_symlink).';

    public function handle(TriggerGitDeploymentAction $trigger): int
    {
        $branch = $this->option('branch');
        $sync = (bool) $this->option('sync');

        try {
            $deployment = $trigger->execute(
                actor: null,
                trigger: DeploymentTrigger::Cli,
                branch: is_string($branch) && trim($branch) !== '' ? trim($branch) : null,
                sync: $sync,
            );

            $this->info("Deployment [{$deployment->public_id}] status: {$deployment->status->value} (branch: {$deployment->branch}, strategy: {$deployment->strategy->value})");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
