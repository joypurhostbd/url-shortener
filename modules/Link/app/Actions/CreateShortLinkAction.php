<?php

declare(strict_types=1);

namespace Modules\Link\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Contracts\SlugGenerator;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\LinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Events\LinkCreated;
use Modules\Link\Models\Link;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Contracts\UrlSafetyChecker;

final class CreateShortLinkAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly DomainResolver $domains,
        private readonly UrlSafetyChecker $urlSafety,
        private readonly CaptchaVerifier $captcha,
        private readonly SlugGenerator $slugGenerator,
        private readonly LinkRepository $links,
    ) {}

    public function execute(CreateLinkData $data): LinkData
    {
        $isGuest = $data->userId === null;

        if ($isGuest) {
            if ($this->features->enabled(Feature::PrivateMode) || ! $this->features->enabled(Feature::AnonymousShortening)) {
                throw ValidationException::withMessages([
                    'original_url' => 'Anonymous link shortening is currently disabled. Please sign in to continue.',
                ]);
            }

            if ($this->captcha->isEnabled() && ! $this->captcha->verify($data->captchaToken, $data->remoteIp)) {
                throw ValidationException::withMessages([
                    'captcha_token' => 'Captcha verification failed. Please try again.',
                ]);
            }
        }

        $url = trim($data->originalUrl);
        $safetyResult = $this->urlSafety->check($url);

        if (! $safetyResult->allowed) {
            throw ValidationException::withMessages([
                'original_url' => $safetyResult->reason ?? 'This destination URL is not allowed.',
            ]);
        }

        $domain = $data->domainId !== null
            ? $this->domains->resolveById($data->domainId)
            : $this->domains->defaultDomain();

        if ($domain === null || ! $domain->isActive() || ! $domain->isSystem) {
            throw ValidationException::withMessages([
                'domain_id' => 'The selected short domain is not available.',
            ]);
        }

        $slug = $this->resolveSlug($domain->id, $data->customSlug);

        $passwordHash = $data->password !== null && $data->password !== ''
            ? Hash::make($data->password)
            : null;

        $link = Link::query()->create([
            'domain_id' => $domain->id,
            'user_id' => $data->userId,
            'anonymous_token' => $isGuest ? $data->anonymousTokenHash : null,
            'slug' => $slug,
            'original_url' => $url,
            'title' => $data->title !== null && trim($data->title) !== '' ? trim($data->title) : null,
            'status' => LinkStatus::Active,
            'redirect_type' => $data->redirectType,
            'password_hash' => $passwordHash,
            'expires_at' => $data->expiresAt,
            'max_clicks' => $data->maxClicks !== null && $data->maxClicks > 0 ? $data->maxClicks : null,
        ]);

        $linkData = $link->toData();

        LinkCreated::dispatch($linkData);

        return $linkData;
    }

    private function resolveSlug(int $domainId, ?string $customSlug): string
    {
        $trimmed = trim((string) $customSlug);

        if ($trimmed === '') {
            return $this->slugGenerator->generate($domainId);
        }

        if (! $this->slugGenerator->isValidFormat($trimmed)) {
            throw ValidationException::withMessages([
                'custom_slug' => 'Custom alias must be 2–128 characters using letters, numbers, hyphens, or underscores.',
            ]);
        }

        if ($this->slugGenerator->isReserved($trimmed)) {
            throw ValidationException::withMessages([
                'custom_slug' => 'This custom alias is reserved by the system. Please choose another.',
            ]);
        }

        if ($this->links->slugExists($domainId, $trimmed)) {
            throw ValidationException::withMessages([
                'custom_slug' => 'This custom alias is already taken on the selected domain.',
            ]);
        }

        return $trimmed;
    }
}
