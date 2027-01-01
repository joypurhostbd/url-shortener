<?php

declare(strict_types=1);

namespace Modules\System\Enums;

enum StepStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
