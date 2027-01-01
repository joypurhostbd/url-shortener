<?php

declare(strict_types=1);

namespace Modules\Integration\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Integration\Models\SlackInstallation;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

final class SlackCommandController extends Controller
{
    public function __invoke(
        Request $request,
        FeatureManager $features,
        SettingsRepository $settings,
        CreateShortLinkAction $creator,
        DomainResolver $domains,
    ): JsonResponse {
        if (! $features->enabled(Feature::Integrations)) {
            return response()->json(['response_type' => 'ephemeral', 'text' => 'Integrations are currently disabled.'], 403);
        }

        $signingSecret = trim((string) $settings->get('integration.slack_signing_secret', config('integration.slack.signing_secret', '')));
        $timestamp = (string) $request->header('X-Slack-Request-Timestamp', '');
        $signature = (string) $request->header('X-Slack-Signature', '');

        if ($signingSecret === '' || ! ctype_digit($timestamp) || $signature === '') {
            return response()->json(['error' => 'Unauthorized Slack signature.'], 401);
        }

        // Prevent replay attacks (> 5 minutes)
        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json(['error' => 'Stale Slack request timestamp.'], 401);
        }

        $baseString = 'v0:'.$timestamp.':'.$request->getContent();
        $expected = 'v0='.hash_hmac('sha256', $baseString, $signingSecret);

        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Invalid Slack request signature.'], 401);
        }

        $teamId = trim((string) $request->input('team_id', ''));
        $rawText = trim((string) $request->input('text', ''));

        if ($teamId === '' && $rawText === '') {
            parse_str($request->getContent(), $parsed);
            if (is_string($parsed['team_id'] ?? null)) {
                $teamId = trim($parsed['team_id']);
            }
            if (is_string($parsed['text'] ?? null)) {
                $rawText = trim($parsed['text']);
            }
        }

        if ($teamId === '' || $rawText === '') {
            return response()->json([
                'response_type' => 'ephemeral',
                'text' => 'Usage: `/shorten https://example.com [optional-alias]`',
            ]);
        }

        $installation = SlackInstallation::query()
            ->where('slack_team_id', $teamId)
            ->where('is_active', true)
            ->first();

        if (! $installation instanceof SlackInstallation) {
            return response()->json([
                'response_type' => 'ephemeral',
                'text' => 'This Slack workspace is not connected yet. Link your Slack Team ID in JoypurHost Shortener -> Integrations.',
            ]);
        }

        $parts = preg_split('/\s+/', $rawText) ?: [];
        $url = (string) ($parts[0] ?? '');
        $alias = isset($parts[1]) && $parts[1] !== '' ? (string) $parts[1] : null;

        try {
            $link = $creator->execute(new CreateLinkData(
                originalUrl: $url,
                userId: $installation->user_id,
                domainId: $installation->default_domain_id,
                customSlug: $alias,
                workspaceId: $installation->workspace_id,
            ));

            $domain = $domains->resolveById($link->domainId) ?? $domains->defaultDomain();
            $shortUrl = $domain->shortUrl($link->slug);

            return response()->json([
                'response_type' => 'in_channel',
                'text' => "Short link created: {$shortUrl}",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'response_type' => 'ephemeral',
                'text' => 'Could not shorten URL: '.$e->getMessage(),
            ]);
        }
    }
}
