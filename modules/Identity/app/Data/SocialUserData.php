<?php

declare(strict_types=1);

namespace Modules\Identity\Data;

use Modules\Identity\Enums\SocialProvider;

final readonly class SocialUserData
{
    public function __construct(
        public SocialProvider $provider,
        public string $providerUserId,
        public string $name,
        public ?string $email,
        public bool $emailVerified = false,
        public ?string $avatarUrl = null,
    ) {}
}
