<?php

declare(strict_types=1);

namespace Modules\Link\Enums;

enum TargetingRuleType: string
{
    case Geo = 'geo';
    case Device = 'device';
}
