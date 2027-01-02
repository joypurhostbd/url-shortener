<?php

declare(strict_types=1);

namespace Modules\Link\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanQuota;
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
use Modules\Link\Models\LinkTargetingRule;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Pixel\Contracts\PixelResolver;
use Modules\Splash\Contracts\SplashResolver;

final class CreateShortLinkAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly DomainResolver $domains,
        private readonly UrlSafetyChecker $urlSafety,
        private readonly CaptchaVerifier $captcha,
        private readonly SlugGenerator $slugGenerator,
        private readonly LinkRepository $links,
        private readonly EntitlementChecker $entitlements,
        private readonly SplashResolver $splashes,
        private readonly PixelResolver $pixels,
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

        foreach ($data->targetingRules as $rule) {
            $ruleCheck = $this->urlSafety->check($rule->destinationUrl);
            if (! $ruleCheck->allowed) {
                throw ValidationException::withMessages([
                    'targeting_rules' => $ruleCheck->reason ?? 'A targeting destination URL is not allowed.',
                ]);
            }
        }

        $domain = $data->domainId !== null
            ? $this->domains->resolveById($data->domainId)
            : $this->domains->defaultDomain();

        $domainAuthorized = $domain !== null
            && $domain->isActive()
            && (
                $domain->isSystem
                || (! $isGuest && ($domain->userId === $data->userId || ($data->workspaceId !== null && $domain->workspaceId === $data->workspaceId)))
            );

        if (! $domainAuthorized) {
            throw ValidationException::withMessages([
                'domain_id' => 'The selected short domain is not available.',
            ]);
        }

        if (! $isGuest && $data->splashPageId !== null) {
            $allowedSplashIds = array_map(
                static fn ($splash): int => $splash->id,
                $this->splashes->availableForUser($data->userId, $data->workspaceId),
            );

            if (! in_array($data->splashPageId, $allowedSplashIds, true)) {
                throw ValidationException::withMessages([
                    'splash_page_id' => 'The selected splash page is not accessible.',
                ]);
            }
        }

        $validatedPixelIds = [];
        if (! $isGuest && $data->pixelIds !== []) {
            $allowedPixelIds = array_map(
                static fn ($pixel): int => $pixel->id,
                $this->pixels->availableForUser($data->userId, $data->workspaceId),
            );

            foreach (array_values(array_unique($data->pixelIds)) as $pixelId) {
                if (! in_array($pixelId, $allowedPixelIds, true)) {
                    throw ValidationException::withMessages([
                        'pixel_ids' => 'One or more selected tracking pixels are not accessible.',
                    ]);
                }
                $validatedPixelIds[] = $pixelId;
            }
        }

        $passwordHash = $data->password !== null && $data->password !== ''
            ? Hash::make($data->password)
            : null;

        /** @var Link $link */
        $link = DB::transaction(function () use ($data, $domain, $isGuest, $url, $passwordHash, $validatedPixelIds): Link {
            if (! $isGuest) {
                $currentCount = Link::query()->where('user_id', $data->userId)->count();
                $this->entitlements->assertWithinQuota($data->userId, $data->workspaceId, PlanQuota::Links, $currentCount);
            }

            $slug = $this->resolveSlug($domain->id, $data->customSlug);

            $created = Link::query()->create([
                'domain_id' => $domain->id,
                'user_id' => $data->userId,
                'workspace_id' => $isGuest ? null : $data->workspaceId,
                'anonymous_token' => $isGuest ? $data->anonymousTokenHash : null,
                'slug' => $slug,
                'original_url' => $url,
                'custom_params' => $data->customParams !== [] ? $data->customParams : null,
                'title' => $data->title !== null && trim($data->title) !== '' ? trim($data->title) : null,
                'status' => LinkStatus::Active,
                'redirect_type' => $data->redirectType,
                'splash_page_id' => $isGuest ? null : $data->splashPageId,
                'auto_media_splash' => ! $isGuest && $data->autoMediaSplash,
                'password_hash' => $passwordHash,
                'expires_at' => $data->expiresAt,
                'max_clicks' => $data->maxClicks !== null && $data->maxClicks > 0 ? $data->maxClicks : null,
            ]);

            foreach ($data->targetingRules as $index => $rule) {
                LinkTargetingRule::query()->create([
                    'link_id' => $created->id,
                    'rule_type' => $rule->ruleType,
                    'country_code' => $rule->countryCode !== null ? strtoupper($rule->countryCode) : null,
                    'region' => $rule->region,
                    'device_type' => $rule->deviceType,
                    'destination_url' => trim($rule->destinationUrl),
                    'priority' => $rule->priority > 0 ? $rule->priority : ($index + 1),
                ]);
            }

            if ($validatedPixelIds !== []) {
                $rows = array_map(
                    static fn (int $pixelId): array => [
                        'link_id' => $created->id,
                        'pixel_id' => $pixelId,
                    ],
                    $validatedPixelIds,
                );

                DB::table('link_pixels')->insert($rows);
            }

            return $created;
        });

        $this->links->invalidateCache($domain->id, $link->slug);

        $linkData = $link->load('targetingRules')->toData();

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
