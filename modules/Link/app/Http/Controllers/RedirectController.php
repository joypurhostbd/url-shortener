<?php

declare(strict_types=1);

namespace Modules\Link\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Link\Actions\ResolveRedirectAction;
use Modules\Link\Data\LinkData;
use Modules\Link\Enums\RedirectOutcome;
use Modules\Link\Events\LinkClicked;
use Modules\Pixel\Contracts\PixelResolver;
use Modules\Splash\Contracts\MediaPageDetector;
use Modules\Splash\Contracts\SplashResolver;

final class RedirectController extends Controller
{
    public function __invoke(
        Request $request,
        string $slug,
        ResolveRedirectAction $resolver,
        FeatureManager $features,
        PixelResolver $pixelResolver,
        SplashResolver $splashResolver,
        MediaPageDetector $mediaDetector,
    ): RedirectResponse|Response {
        $host = $request->getHost();
        $ip = $request->ip();
        $ua = $request->userAgent();

        $initial = $resolver->execute($host, $slug, isPasswordUnlocked: false, ipAddress: $ip, userAgent: $ua);

        if ($initial->outcome === RedirectOutcome::PasswordRequired && $initial->link !== null) {
            $sessionKey = self::unlockSessionKey($initial->link->publicId);

            if ($request->session()->get($sessionKey) === true) {
                $initial = $resolver->execute($host, $slug, isPasswordUnlocked: true, ipAddress: $ip, userAgent: $ua);
            }
        }

        return match ($initial->outcome) {
            RedirectOutcome::Redirect => $this->performRedirect(
                $request,
                $initial->link,
                (string) $initial->targetUrl,
                $initial->httpStatus,
                $features,
                $pixelResolver,
                $splashResolver,
                $mediaDetector,
            ),
            RedirectOutcome::PasswordRequired => redirect()->route('link.unlock.show', [
                'publicId' => $initial->link?->publicId,
            ]),
            RedirectOutcome::Expired => response()->view('link::unavailable', [
                'heading' => 'Link Expired',
                'message' => 'This short link has expired and is no longer active.',
            ], 410),
            RedirectOutcome::ClickLimitReached => response()->view('link::unavailable', [
                'heading' => 'Click Limit Reached',
                'message' => 'This short link has reached its maximum number of visits.',
            ], 410),
            RedirectOutcome::Disabled => response()->view('link::unavailable', [
                'heading' => 'Link Unavailable',
                'message' => 'This short link has been disabled.',
            ], 410),
            RedirectOutcome::NotFound => $initial->targetUrl !== null
                ? redirect()->away($initial->targetUrl, 302)
                : abort(404),
        };
    }

    public static function unlockSessionKey(string $publicId): string
    {
        return 'link_unlocked.'.$publicId;
    }

    private function performRedirect(
        Request $request,
        ?LinkData $link,
        string $targetUrl,
        int $status,
        FeatureManager $features,
        PixelResolver $pixelResolver,
        SplashResolver $splashResolver,
        MediaPageDetector $mediaDetector,
    ): RedirectResponse|Response {
        if ($link !== null) {
            LinkClicked::dispatch(
                linkId: $link->id,
                linkPublicId: $link->publicId,
                domainId: $link->domainId,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
                referer: $request->headers->get('referer'),
                clickedAtIso: now()->toIso8601String(),
                ownerUserId: $link->userId,
                workspaceId: $link->workspaceId,
                slug: $link->slug,
            );
        }

        if ($link !== null) {
            $pixels = ($link->pixelIds !== [] && $features->enabled(Feature::Pixels))
                ? $pixelResolver->resolveActiveByIds($link->pixelIds)
                : [];

            $splash = ($link->splashPageId !== null && $features->enabled(Feature::SplashPages))
                ? $splashResolver->resolveById($link->splashPageId)
                : null;

            $media = ($link->autoMediaSplash && $features->enabled(Feature::SplashPages))
                ? $mediaDetector->detect($targetUrl)
                : null;

            if ($pixels !== [] || $splash !== null || $media !== null) {
                $countdown = $splash !== null
                    ? $splash->countdownSeconds
                    : ($media !== null ? 0 : 1);

                return response()->view('link::interstitial', [
                    'link' => $link,
                    'targetUrl' => $targetUrl,
                    'pixelSnippets' => $pixelResolver->renderHeadSnippets($pixels),
                    'splash' => $splash,
                    'media' => $media,
                    'countdown' => $countdown,
                ], 200, [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ]);
            }
        }

        $response = redirect()->away($targetUrl, $status);

        if ($status === 302) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return $response;
    }
}
