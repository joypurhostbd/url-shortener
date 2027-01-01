<?php

declare(strict_types=1);

namespace Modules\Developer\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\DeleteShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\LinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class ApiLinkController extends Controller
{
    public function __construct(
        private readonly LinkRepository $links,
        private readonly DomainResolver $domains,
        private readonly WorkspaceContext $workspaces,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $limit = max(1, min(100, (int) $request->query('limit', '50')));
        $workspace = $this->workspaces->currentFor($user);

        $items = array_map(
            fn (LinkData $link): array => $this->serializeLink($link),
            $this->links->forUserOrWorkspace($user->id, $workspace->id, $limit),
        );

        return response()->json(['data' => $items]);
    }

    public function store(Request $request, CreateShortLinkAction $creator): JsonResponse
    {
        $user = $this->user($request);

        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'custom_slug' => ['nullable', 'string', 'max:128'],
            'title' => ['nullable', 'string', 'max:255'],
            'domain_id' => ['nullable', 'integer'],
            'redirect_type' => ['nullable', 'integer', 'in:301,302'],
            'password' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
            'custom_params' => ['nullable', 'array'],
            'custom_params.*' => ['string', 'max:255'],
            'auto_media_splash' => ['nullable', 'boolean'],
        ]);

        /** @var array<string, string> $customParams */
        $customParams = is_array($validated['custom_params'] ?? null) ? $validated['custom_params'] : [];
        $workspace = $this->workspaces->currentFor($user);

        $link = $creator->execute(new CreateLinkData(
            originalUrl: (string) $validated['url'],
            userId: $user->id,
            domainId: isset($validated['domain_id']) ? (int) $validated['domain_id'] : null,
            customSlug: isset($validated['custom_slug']) ? (string) $validated['custom_slug'] : null,
            title: isset($validated['title']) ? (string) $validated['title'] : null,
            redirectType: RedirectType::tryFrom((int) ($validated['redirect_type'] ?? 302)) ?? RedirectType::Temporary,
            password: isset($validated['password']) ? (string) $validated['password'] : null,
            expiresAt: isset($validated['expires_at']) ? Carbon::parse((string) $validated['expires_at']) : null,
            maxClicks: isset($validated['max_clicks']) ? (int) $validated['max_clicks'] : null,
            workspaceId: $workspace->id,
            customParams: $customParams,
            autoMediaSplash: (bool) ($validated['auto_media_splash'] ?? false),
        ));

        return response()->json(['data' => $this->serializeLink($link)], 201);
    }

    public function show(Request $request, string $publicId): JsonResponse
    {
        $user = $this->user($request);
        $link = $this->links->findByPublicId($publicId);
        abort_if($link === null, 404);
        abort_unless($this->canView($user, $link), 403);

        return response()->json(['data' => $this->serializeLink($link)]);
    }

    public function update(Request $request, string $publicId, UpdateShortLinkAction $updater): JsonResponse
    {
        $user = $this->user($request);
        $existing = $this->links->findByPublicId($publicId);
        abort_if($existing === null, 404);

        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'url' => ['sometimes', 'string', 'max:2048'],
            'title' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'in:active,disabled,archived'],
            'redirect_type' => ['sometimes', 'integer', 'in:301,302'],
            'password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['sometimes', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
        ]);

        $updated = $updater->execute($user, $publicId, new UpdateLinkData(
            originalUrl: (string) ($validated['url'] ?? $existing->originalUrl),
            title: array_key_exists('title', $validated) ? ($validated['title'] !== null ? (string) $validated['title'] : null) : $existing->title,
            status: isset($validated['status']) ? LinkStatus::from((string) $validated['status']) : $existing->status,
            redirectType: isset($validated['redirect_type']) ? RedirectType::from((int) $validated['redirect_type']) : $existing->redirectType,
            password: isset($validated['password']) ? (string) $validated['password'] : null,
            clearPassword: (bool) ($validated['clear_password'] ?? false),
            expiresAt: array_key_exists('expires_at', $validated)
                ? ($validated['expires_at'] !== null ? Carbon::parse((string) $validated['expires_at']) : null)
                : $existing->expiresAt,
            maxClicks: array_key_exists('max_clicks', $validated)
                ? ($validated['max_clicks'] !== null ? (int) $validated['max_clicks'] : null)
                : $existing->maxClicks,
        ));

        return response()->json(['data' => $this->serializeLink($updated)]);
    }

    public function destroy(Request $request, string $publicId, DeleteShortLinkAction $deleter): JsonResponse
    {
        $user = $this->user($request);
        $deleter->execute($user, $publicId);

        return response()->json(['deleted' => true]);
    }

    public function stats(Request $request, string $publicId, AnalyticsReader $analytics): JsonResponse
    {
        $user = $this->user($request);
        $link = $this->links->findByPublicId($publicId);
        abort_if($link === null, 404);
        abort_unless($this->canView($user, $link), 403);

        $days = max(1, min(365, (int) $request->query('days', '30')));
        $summary = $analytics->summary(AnalyticsSubjectType::Link, $link->id, $days);

        return response()->json([
            'data' => [
                'public_id' => $link->publicId,
                'days' => $days,
                'total_clicks' => $summary->totalHits,
                'unique_clicks' => $summary->uniqueHits,
                'daily_series' => $summary->dailySeries,
                'top_countries' => $summary->topCountries,
                'top_referrers' => $summary->topReferrers,
                'top_devices' => $summary->topDevices,
            ],
        ]);
    }

    private function canView(User $user, LinkData $link): bool
    {
        if ($link->userId === $user->id) {
            return true;
        }

        return $link->workspaceId !== null
            && $this->workspaces->canPerform($user, $link->workspaceId, WorkspacePermission::View);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLink(LinkData $link): array
    {
        $domain = $this->domains->resolveById($link->domainId) ?? $this->domains->defaultDomain();

        return [
            'public_id' => $link->publicId,
            'short_url' => $domain->shortUrl($link->slug),
            'slug' => $link->slug,
            'original_url' => $link->originalUrl,
            'title' => $link->title,
            'status' => $link->status->value,
            'redirect_type' => $link->redirectType->value,
            'clicks_count' => $link->clicksCount,
            'custom_params' => $link->customParams,
            'expires_at' => $link->expiresAt?->toIso8601String(),
            'created_at' => $link->createdAt?->toIso8601String(),
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
