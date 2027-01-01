<?php

declare(strict_types=1);

namespace Modules\Integration\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Modules\Integration\Actions\RegisterWebhookAction;
use Modules\Integration\Enums\WebhookEventType;
use Modules\Integration\Models\WebhookEndpoint;

final class ZapierHookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $hooks = WebhookEndpoint::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->map(static fn (WebhookEndpoint $ep): array => [
                'public_id' => $ep->public_id,
                'name' => $ep->name,
                'url' => $ep->url,
                'events' => $ep->events,
                'source' => $ep->source,
                'is_active' => $ep->is_active,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $hooks]);
    }

    public function subscribe(Request $request, RegisterWebhookAction $registrar): JsonResponse
    {
        $user = $this->user($request);

        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'hookUrl' => ['required_without:url', 'string', 'max:2048'],
            'url' => ['required_without:hookUrl', 'string', 'max:2048'],
            'event' => ['nullable', 'string'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        $targetUrl = (string) ($validated['hookUrl'] ?? $validated['url'] ?? '');

        /** @var list<string> $events */
        $events = is_array($validated['events'] ?? null)
            ? array_values(array_map(static fn (mixed $e): string => (string) $e, $validated['events']))
            : [isset($validated['event']) ? (string) $validated['event'] : WebhookEventType::LinkCreated->value];

        $result = $registrar->execute(
            user: $user,
            name: (string) ($validated['name'] ?? 'Zapier REST Hook'),
            url: $targetUrl,
            events: $events,
            source: isset($validated['hookUrl']) ? 'zapier' : 'custom',
        );

        return response()->json([
            'data' => [
                'id' => $result['endpoint']->public_id,
                'public_id' => $result['endpoint']->public_id,
                'url' => $result['endpoint']->url,
                'events' => $result['endpoint']->events,
                'signing_secret' => $result['signing_secret'],
            ],
        ], 201);
    }

    public function unsubscribe(Request $request, string $publicId): JsonResponse
    {
        $user = $this->user($request);
        $endpoint = WebhookEndpoint::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($user)->authorize('delete', $endpoint);
        $endpoint->delete();

        return response()->json(['deleted' => true]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
