<?php

declare(strict_types=1);

namespace Modules\Link\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\LinkData;
use Modules\Link\Support\AnonymousTokenService;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Enums\CaptchaDriver;

class GuestShortener extends Component
{
    public string $original_url = '';

    public string $custom_slug = '';

    public ?int $domain_id = null;

    public string $captcha_token = '';

    public ?string $createdShortUrl = null;

    public ?string $createdOriginalUrl = null;

    public function mount(DomainResolver $domains): void
    {
        $this->domain_id = $domains->defaultDomain()->id;
    }

    public function shorten(
        CreateShortLinkAction $creator,
        DomainResolver $domains,
        AnonymousTokenService $anonymousTokens,
    ): void {
        $rateKey = 'guest-shorten:'.(request()->ip() ?: 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $seconds = RateLimiter::availableIn($rateKey);

            throw ValidationException::withMessages([
                'original_url' => "Too many requests. Please try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $this->validate([
            'original_url' => ['required', 'string', 'max:2048'],
            'custom_slug' => ['nullable', 'string', 'max:128'],
            'domain_id' => ['nullable', 'integer'],
        ]);

        $authenticatedUser = auth()->user();
        $userId = $authenticatedUser instanceof User ? $authenticatedUser->id : null;

        $tokenHash = $userId !== null
            ? null
            : $anonymousTokens->ensureTokenHash();

        $link = $creator->execute(new CreateLinkData(
            originalUrl: $this->original_url,
            userId: $userId,
            domainId: $this->domain_id,
            customSlug: $this->custom_slug !== '' ? $this->custom_slug : null,
            anonymousTokenHash: $tokenHash,
            captchaToken: $this->captcha_token !== '' ? $this->captcha_token : null,
            remoteIp: request()->ip(),
        ));

        $domain = $domains->resolveById($link->domainId) ?? $domains->defaultDomain();

        $this->createdShortUrl = $link->shortUrl($domain);
        $this->createdOriginalUrl = $link->originalUrl;
        $this->original_url = '';
        $this->custom_slug = '';
        $this->captcha_token = '';
    }

    public function render(
        FeatureManager $features,
        DomainResolver $domains,
        LinkRepository $links,
        AnonymousTokenService $anonymousTokens,
        CaptchaVerifier $captcha,
    ): View {
        $isPrivate = $features->enabled(Feature::PrivateMode);
        $canShorten = auth()->check() || (! $isPrivate && $features->enabled(Feature::AnonymousShortening));
        $showHistory = ! auth()->check() && ! $isPrivate && $features->enabled(Feature::AnonymousHistory);

        $systemDomains = $domains->activeSystemDomains();
        $domainMap = [];

        foreach ($systemDomains as $domain) {
            $domainMap[$domain->id] = $domain;
        }

        /** @var list<array{short_url: string, original_url: string, clicks_count: int, slug: string}> $recentLinks */
        $recentLinks = [];

        if ($showHistory) {
            $hash = $anonymousTokens->currentTokenHash();
            if ($hash !== null) {
                $limit = (int) config('link.anonymous_history_limit', 10);
                $defaultDomain = $domains->defaultDomain();

                $recentLinks = array_map(
                    static function (LinkData $item) use ($domainMap, $defaultDomain): array {
                        /** @var DomainData $domain */
                        $domain = $domainMap[$item->domainId] ?? $defaultDomain;

                        return [
                            'short_url' => $item->shortUrl($domain),
                            'original_url' => $item->originalUrl,
                            'clicks_count' => $item->clicksCount,
                            'slug' => $item->slug,
                        ];
                    },
                    $links->recentForAnonymousToken($hash, $limit),
                );
            }
        }

        $captchaDriver = ! auth()->check() && $captcha->isEnabled()
            ? $captcha->driver()
            : CaptchaDriver::None;

        return view('link::livewire.guest-shortener', [
            'isPrivate' => $isPrivate,
            'canShorten' => $canShorten,
            'showHistory' => $showHistory,
            'systemDomains' => $systemDomains,
            'recentLinks' => $recentLinks,
            'captchaDriver' => $captchaDriver,
            'captchaSiteKey' => $captcha->siteKey(),
        ]);
    }
}
