<?php

declare(strict_types=1);

namespace Modules\Integration\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Modules\Integration\Actions\RegisterWebhookAction;
use Modules\Integration\Enums\WebhookEventType;
use Modules\Integration\Models\SlackInstallation;
use Modules\Integration\Models\WebhookEndpoint;

class IntegrationManager extends Component
{
    public string $name = '';

    public string $url = '';

    /** @var list<string> */
    public array $events = ['link.created'];

    public string $slack_team_id = '';

    public string $slack_team_name = '';

    public ?string $newSigningSecret = null;

    public ?string $flashMessage = null;

    public function createWebhook(RegisterWebhookAction $registrar): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:2048'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['in:link.created,link.clicked'],
        ]);

        $result = $registrar->execute($user, $this->name, $this->url, $this->events, 'custom');
        $this->newSigningSecret = $result['signing_secret'];
        $this->reset(['name', 'url']);
        $this->events = [WebhookEventType::LinkCreated->value];
        $this->flashMessage = 'Webhook endpoint registered. Copy the signing secret now.';
    }

    public function deleteWebhook(string $publicId): void
    {
        $user = $this->authenticatedUser();
        $endpoint = WebhookEndpoint::query()->where('public_id', $publicId)->firstOrFail();

        Gate::forUser($user)->authorize('delete', $endpoint);
        $endpoint->delete();
        $this->flashMessage = 'Webhook removed.';
    }

    public function connectSlack(): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'slack_team_id' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9]+$/i'],
            'slack_team_name' => ['required', 'string', 'max:150'],
        ]);

        SlackInstallation::query()->updateOrCreate(
            ['slack_team_id' => strtoupper(trim($this->slack_team_id))],
            [
                'user_id' => $user->id,
                'team_name' => trim($this->slack_team_name),
                'is_active' => true,
            ],
        );

        $this->reset(['slack_team_id', 'slack_team_name']);
        $this->flashMessage = 'Slack workspace linked for /shorten slash commands.';
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();

        return view('integration::livewire.integration-manager', [
            'endpoints' => WebhookEndpoint::query()
                ->with(['deliveries' => static fn ($q) => $q->latest('id')->limit(3)])
                ->where('user_id', $user->id)
                ->latest('id')
                ->get(),
            'slackInstallations' => SlackInstallation::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->get(),
            'slackCommandUrl' => route('integration.slack.command'),
            'zapierSubscribeUrl' => rtrim((string) config('app.url'), '/').'/api/v1/hooks/subscribe',
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
