<?php

declare(strict_types=1);

namespace Modules\Link\Enums;

enum RedirectOutcome: string
{
    case Redirect = 'redirect';
    case PasswordRequired = 'password_required';
    case Expired = 'expired';
    case ClickLimitReached = 'click_limit_reached';
    case Disabled = 'disabled';
    case NotFound = 'not_found';
}
