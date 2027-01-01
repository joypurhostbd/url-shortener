<?php

declare(strict_types=1);

namespace Modules\Integration\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Integration\Enums\WebhookEventType;
use Modules\Integration\Models\WebhookEndpoint;
use Modules\Moderation\Contracts\UrlSafetyChecker;

final class RegisterWebhookAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly UrlSafetyChecker $urlSafety,
    ) {}

    /**
     * @param  list<string>  $events
     * @return array{endpoint: WebhookEndpoint, signing_secret: string}
     */
    public function execute(
        User $user,
        string $name,
        string $url,
        array $events,
        string $source = 'custom',
        ?int $workspaceId = null,
    ): array {
        if (! $this->features->enabled(Feature::Integrations)) {
            throw ValidationException::withMessages(['url' => 'Integrations & webhooks are currently disabled.']);
        }

        $trimmedUrl = trim($url);
        $safety = $this->urlSafety->check($trimmedUrl);
        if (! $safety->allowed) {
            throw ValidationException::withMessages([
                'url' => $safety->reason ?? 'This webhook target URL is not allowed.',
            ]);
        }

        $validEvents = array_values(array_intersect($events, WebhookEventType::values()));
        if ($validEvents === []) {
            throw ValidationException::withMessages(['events' => 'Select at least one valid webhook event.']);
        }

        $maxWebhooks = max(1, (int) config('integration.max_webhooks_per_user', 20));
        if (WebhookEndpoint::query()->where('user_id', $user->id)->count() >= $maxWebhooks) {
            throw ValidationException::withMessages(['url' => "Maximum of {$maxWebhooks} webhook endpoints reached."]);
        }

        $plainSecret = 'whsec_'.Str::random(32);

        $endpoint = WebhookEndpoint::query()->create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'name' => trim($name) !== '' ? trim($name) : 'Webhook Endpoint',
            'url' => $trimmedUrl,
            'secret_encrypted' => Crypt::encryptString($plainSecret),
            'events' => $validEvents,
            'source' => in_array($source, ['custom', 'zapier'], true) ? $source : 'custom',
            'is_active' => true,
        ]);

        return [
            'endpoint' => $endpoint,
            'signing_secret' => $plainSecret,
        ];
    }
}
