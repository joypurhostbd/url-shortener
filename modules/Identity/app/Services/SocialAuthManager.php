<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use InvalidArgumentException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Identity\Contracts\SocialOAuthProvider;
use Modules\Identity\Enums\SocialProvider;

final class SocialAuthManager
{
    /** @var array<string, SocialOAuthProvider> */
    private array $providers = [];

    /**
     * @param  iterable<SocialOAuthProvider>  $providers
     */
    public function __construct(
        private readonly FeatureManager $features,
        iterable $providers,
    ) {
        foreach ($providers as $provider) {
            $this->providers[$provider->provider()->value] = $provider;
        }
    }

    public function driver(SocialProvider $provider): SocialOAuthProvider
    {
        if (! isset($this->providers[$provider->value])) {
            throw new InvalidArgumentException("Social OAuth provider [{$provider->value}] is not registered.");
        }

        return $this->providers[$provider->value];
    }

    /**
     * @return list<SocialOAuthProvider>
     */
    public function enabledProviders(): array
    {
        if (! $this->features->enabled(Feature::SocialLogins)) {
            return [];
        }

        return array_values(array_filter(
            $this->providers,
            static fn (SocialOAuthProvider $provider): bool => $provider->isEnabled(),
        ));
    }
}
