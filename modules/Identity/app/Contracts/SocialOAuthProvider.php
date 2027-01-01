<?php

declare(strict_types=1);

namespace Modules\Identity\Contracts;

use Modules\Identity\Data\SocialUserData;
use Modules\Identity\Enums\SocialProvider;

interface SocialOAuthProvider
{
    public function provider(): SocialProvider;

    public function isEnabled(): bool;

    public function authorizationUrl(string $redirectUri, string $state, ?string $codeChallenge = null): string;

    public function fetchUser(string $code, string $redirectUri, ?string $codeVerifier = null): SocialUserData;
}
