<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Actions\RollbackGitDeploymentAction;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Models\SystemGitDeployment;

final class GitRollbackCommand extends Command
{
    protected $signature = 'system:git-rollback
        {--deployment= : Target deployment public_id (defaults to previous active deployment)}
        {--sync : Run rollback synchronously}';

    protected $description = 'Roll back to a previously successful Git deployment commit or release directory.';

    public function handle(RollbackGitDeploymentAction $rollback): int
    {
        $targetPublicId = trim((string) $this->option('deployment'));
        $sync = (bool) $this->option('sync');

        $target = $targetPublicId !== ''
            ? SystemGitDeployment::query()->where('public_id', $targetPublicId)->first()
            : SystemGitDeployment::query()
                ->where('status', DeploymentStatus::Active)
                ->latest('id')
                ->skip(1)
                ->first();

        if ($target === null) {
            $this->error('No eligible target deployment found for rollback.');

            return self::FAILURE;
        }

        try {
            $record = $rollback->execute(null, $target, $sync, true);
            $this->info("Rollback [{$record->public_id}] to [{$target->public_id}] ({$target->shortToCommit()}) status: {$record->status->value}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
