<?php

declare(strict_types=1);

namespace Modules\System\Enums;

enum DeploymentTrigger: string
{
    case Manual = 'manual';
    case Webhook = 'webhook';
    case Rollback = 'rollback';
    case Cli = 'cli';
}
