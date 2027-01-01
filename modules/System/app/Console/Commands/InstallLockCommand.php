<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Services\InstallerState;

final class InstallLockCommand extends Command
{
    protected $signature = 'system:install-lock {--by=cli : Identifier recorded in installed.lock}';

    protected $description = 'Write storage/app/installed.lock to permanently lock the Web Installer.';

    public function handle(InstallerState $state): int
    {
        $state->writeLockFile((string) $this->option('by'));
        $this->info('Installer locked at: '.$state->lockFilePath());

        return self::SUCCESS;
    }
}
