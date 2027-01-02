<?php

declare(strict_types=1);

namespace Modules\Moderation\Providers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Moderation\Enums\CaptchaDriver;
use Modules\Moderation\Services\Captcha\RecaptchaV3Driver;
use Modules\Moderation\Services\Captcha\SettingsCaptchaVerifier;
use Modules\Moderation\Services\Captcha\TurnstileDriver;
use Modules\Moderation\Services\DefaultUrlSafetyChecker;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ModerationServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Moderation';

    protected string $nameLower = 'moderation';

    /**
     * @var list<class-string>
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(
            UrlSafetyChecker::class,
            static function (Application $app): UrlSafetyChecker {
                /** @var CacheFactory $cacheFactory */
                $cacheFactory = $app->make(CacheFactory::class);

                $resolveDnsConfig = config('moderation.resolve_dns');
                $resolveDns = $resolveDnsConfig !== null
                    ? (bool) $resolveDnsConfig
                    : ! $app->environment('testing');

                return new DefaultUrlSafetyChecker(
                    cache: $cacheFactory->store(),
                    domains: $app->make(DomainResolver::class),
                    cacheKey: (string) config('moderation.cache_key', 'moderation:blacklist_rules:active'),
                    cacheTtlSeconds: (int) config('moderation.cache_ttl_seconds', 3600),
                    allowPrivateHosts: (bool) config('moderation.allow_private_hosts', false),
                    resolveDns: $resolveDns,
                );
            },
        );

        $this->app->singleton(
            CaptchaVerifier::class,
            static function (Application $app): CaptchaVerifier {
                $timeout = (int) config('moderation.captcha.timeout_seconds', 5);

                return new SettingsCaptchaVerifier(
                    settings: $app->make(SettingsRepository::class),
                    drivers: [
                        CaptchaDriver::RecaptchaV3->value => new RecaptchaV3Driver(
                            verifyUrl: (string) config('moderation.captcha.recaptcha_verify_url', 'https://www.google.com/recaptcha/api/siteverify'),
                            timeoutSeconds: $timeout,
                        ),
                        CaptchaDriver::Turnstile->value => new TurnstileDriver(
                            verifyUrl: (string) config('moderation.captcha.turnstile_verify_url', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
                            timeoutSeconds: $timeout,
                        ),
                    ],
                    defaultMinScore: (float) config('moderation.captcha.default_min_score', 0.5),
                );
            },
        );
    }
}
