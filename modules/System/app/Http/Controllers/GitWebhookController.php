<?php

declare(strict_types=1);

namespace Modules\System\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Modules\System\Actions\TriggerGitDeploymentAction;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Services\GitSettings;

final class GitWebhookController extends Controller
{
    private const ZERO_SHA = '0000000000000000000000000000000000000000';

    public function handle(
        string $provider,
        Request $request,
        GitSettings $settings,
        TriggerGitDeploymentAction $trigger,
    ): JsonResponse {
        $normalizedProvider = strtolower(trim($provider));
        if (! in_array($normalizedProvider, ['github', 'gitlab'], true)) {
            return response()->json(['error' => 'Unsupported Git webhook provider.'], 400);
        }

        // Uniform fail-closed rejection (never leak internal enabled/secret state before auth)
        $secret = $settings->webhookSecret();
        $rawContent = $request->getContent();
        if (
            ! $settings->isEnabled()
            || ! $settings->autoDeploy()
            || $secret === ''
            || ! $this->verifySignature($normalizedProvider, $secret, $request, $rawContent)
        ) {
            return response()->json(['error' => 'Webhook unauthorized or disabled.'], 403);
        }

        // Verify provider event type header is strictly a push event
        if (! $this->isPushEvent($normalizedProvider, $request)) {
            return response()->json(['ignored' => true, 'reason' => 'Unsupported event type.'], 200);
        }

        // Replay protection via delivery UUID header when provided
        $deliveryId = $this->extractDeliveryId($normalizedProvider, $request);
        if ($deliveryId !== '' && ! Cache::add("system:git:webhook:delivery:{$normalizedProvider}:{$deliveryId}", 1, 86400)) {
            return response()->json(['ignored' => true, 'reason' => 'Duplicate webhook delivery ignored.'], 200);
        }

        $payload = $this->decodePayload($request, $rawContent);
        $ref = trim((string) ($payload['ref'] ?? ''));

        if (! str_starts_with($ref, 'refs/heads/')) {
            return response()->json(['ignored' => true, 'reason' => 'Not a branch push event.'], 200);
        }

        // Ignore branch deletion events
        $after = trim((string) ($payload['after'] ?? ''));
        if (($payload['deleted'] ?? false) === true || $after === self::ZERO_SHA) {
            return response()->json(['ignored' => true, 'reason' => 'Branch deletion event ignored.'], 200);
        }

        $branch = substr($ref, strlen('refs/heads/'));
        if ($branch !== $settings->branch()) {
            return response()->json([
                'ignored' => true,
                'reason' => "Push branch [{$branch}] does not match configured branch [{$settings->branch()}].",
            ], 200);
        }

        try {
            $deployment = $trigger->execute(
                actor: null,
                trigger: DeploymentTrigger::Webhook,
                branch: $branch,
                sync: false,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['ignored' => true, 'reason' => $e->getMessage()], 200);
        }

        return response()->json([
            'accepted' => true,
            'deployment_id' => $deployment->public_id,
            'branch' => $deployment->branch,
            'status' => $deployment->status->value,
        ], 202);
    }

    private function verifySignature(string $provider, string $secret, Request $request, string $rawContent): bool
    {
        if ($provider === 'github') {
            $header = trim((string) $request->header('X-Hub-Signature-256', ''));
            if (! str_starts_with($header, 'sha256=')) {
                return false;
            }

            $expected = 'sha256='.hash_hmac('sha256', $rawContent, $secret);

            return hash_equals($expected, $header);
        }

        $token = trim((string) $request->header('X-Gitlab-Token', ''));

        return $token !== '' && hash_equals($secret, $token);
    }

    private function isPushEvent(string $provider, Request $request): bool
    {
        if ($provider === 'github') {
            $event = strtolower(trim((string) $request->header('X-GitHub-Event', '')));

            return $event === 'push';
        }

        $event = strtolower(trim((string) $request->header('X-Gitlab-Event', '')));

        return $event === 'push hook';
    }

    private function extractDeliveryId(string $provider, Request $request): string
    {
        $raw = $provider === 'github'
            ? (string) $request->header('X-GitHub-Delivery', '')
            : (string) $request->header('X-Gitlab-Event-UUID', '');

        $clean = trim($raw);

        return preg_match('/^[A-Za-z0-9._-]{1,128}$/', $clean) === 1 ? $clean : '';
    }

    /**
     * Support both application/json and GitHub's application/x-www-form-urlencoded payload field.
     *
     * @return array<string, mixed>
     */
    private function decodePayload(Request $request, string $rawContent): array
    {
        /** @var array<string, mixed> $json */
        $json = $request->json()->all();
        if ($json !== []) {
            return $json;
        }

        $formPayload = $request->input('payload');
        if (is_string($formPayload) && $formPayload !== '') {
            $decoded = json_decode($formPayload, true);

            return is_array($decoded) ? $decoded : [];
        }

        $fallback = json_decode($rawContent, true);

        return is_array($fallback) ? $fallback : [];
    }
}
