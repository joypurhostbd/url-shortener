<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Integration\Models\SlackInstallation;
use Modules\Integration\Models\WebhookDelivery;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(SystemDomainSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('registers Zapier REST hooks with SSRF defense and dispatches HMAC-signed webhooks on link creation', function (): void {
    Http::fake([
        'https://hooks.zapier.com/*' => Http::response(['status' => 'accepted'], 200),
    ]);

    $user = User::factory()->create();
    $user->assignRole(RoleName::User->value);
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    Subscription::query()->create([
        'user_id' => $user->id,
        'plan_id' => $proPlan->id,
        'billing_cycle' => BillingCycle::Monthly,
        'status' => SubscriptionStatus::Active,
        'gateway' => 'bank_transfer',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);

    $token = $user->createToken('Zapier')->plainTextToken;

    // SSRF target blocked
    $this->withToken($token)
        ->postJson('/api/v1/hooks/subscribe', [
            'hookUrl' => 'http://127.0.0.1/internal-admin',
            'event' => 'link.created',
        ])
        ->assertUnprocessable();

    // Valid Zapier REST Hook subscription succeeds
    $sub = $this->withToken($token)
        ->postJson('/api/v1/hooks/subscribe', [
            'hookUrl' => 'https://hooks.zapier.com/hooks/catch/12345/abcdef/',
            'event' => 'link.created',
        ])
        ->assertCreated();

    $hookId = (string) $sub->json('data.public_id');
    $secret = (string) $sub->json('data.signing_secret');
    expect($secret)->toStartWith('whsec_');

    // Creating a short link triggers HMAC-signed webhook delivery
    app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/zapier-trigger',
        userId: $user->id,
        customSlug: 'zap-demo',
    ));

    Http::assertSent(function ($request) use ($secret): bool {
        $sig = (string) $request->header('X-JoypurHost-Signature')[0];
        $expected = 'sha256='.hash_hmac('sha256', $request->body(), $secret);

        return $request->url() === 'https://hooks.zapier.com/hooks/catch/12345/abcdef/'
            && hash_equals($expected, $sig);
    });

    expect(WebhookDelivery::query()->where('event_name', 'link.created')->where('succeeded', true)->count())->toBe(1);

    // Unsubscribe hook
    $this->withToken($token)->deleteJson("/api/v1/hooks/{$hookId}")->assertOk()->assertJsonPath('deleted', true);

    $this->actingAs($user)->get('/integrations')->assertOk()->assertSee('Slack, Zapier, Webhooks');
});

it('verifies Slack X-Slack-Signature (fail-closed) and shortens links via /shorten command', function (): void {
    $user = User::factory()->create();
    $user->assignRole(RoleName::SuperAdmin->value);

    app(SettingsRepository::class)->set('integration.slack_signing_secret', 'slack-secret-key-2027', encrypt: true);

    SlackInstallation::query()->create([
        'user_id' => $user->id,
        'slack_team_id' => 'TJOYPURHOST',
        'team_name' => 'JoypurHost Ops',
        'is_active' => true,
    ]);

    $rawBody = http_build_query([
        'team_id' => 'TJOYPURHOST',
        'text' => 'https://example.org/slack-promo slack-deal',
    ]);

    // Unsigned request rejected
    $this->call('POST', '/webhooks/integrations/slack/command', [], [], [], [
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
    ], $rawBody)->assertStatus(401);

    // Stale timestamp (> 5 min) rejected
    $staleTs = (string) (time() - 600);
    $staleSig = 'v0='.hash_hmac('sha256', "v0:{$staleTs}:{$rawBody}", 'slack-secret-key-2027');
    $this->call('POST', '/webhooks/integrations/slack/command', [], [], [], [
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        'HTTP_X_SLACK_REQUEST_TIMESTAMP' => $staleTs,
        'HTTP_X_SLACK_SIGNATURE' => $staleSig,
    ], $rawBody)->assertStatus(401);

    // Valid signed Slack slash command creates short link
    $ts = (string) time();
    $sig = 'v0='.hash_hmac('sha256', "v0:{$ts}:{$rawBody}", 'slack-secret-key-2027');
    $response = $this->call('POST', '/webhooks/integrations/slack/command', [], [], [], [
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        'HTTP_X_SLACK_REQUEST_TIMESTAMP' => $ts,
        'HTTP_X_SLACK_SIGNATURE' => $sig,
    ], $rawBody);

    $response->assertOk()
        ->assertJsonPath('response_type', 'in_channel');
    expect((string) $response->json('text'))->toContain('/slack-deal');
});
