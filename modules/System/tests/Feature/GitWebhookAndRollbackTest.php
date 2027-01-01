<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Queue;
use Modules\System\Actions\TriggerGitDeploymentAction;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Jobs\RunGitDeploymentJob;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\GitSettings;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('enforces fail-closed stateless GitHub/GitLab webhooks, event filtering, branch-delete ignore, and replay deduplication', function (): void {
    Queue::fake();
    $settings = app(GitSettings::class);

    // 1. Disabled by default -> uniform 403 (does not leak internal config state)
    $this->postJson('/webhooks/system/git/github', ['ref' => 'refs/heads/main'])
        ->assertForbidden();

    // 2. Enabled, auto_deploy off -> 403
    $settings->save(['enabled' => true, 'auto_deploy' => false, 'branch' => 'main']);
    $this->postJson('/webhooks/system/git/github', ['ref' => 'refs/heads/main'])
        ->assertForbidden();

    // 3. Enabled + auto_deploy on, but empty secret -> fail-closed 403
    $settings->save(['auto_deploy' => true]);
    $this->postJson('/webhooks/system/git/github', ['ref' => 'refs/heads/main'])
        ->assertForbidden();

    // 4. Configure encrypted webhook secret
    $secret = 'super-secret-git-webhook-key-2027';
    $settings->save(['webhook_secret' => $secret]);

    $payload = json_encode(['ref' => 'refs/heads/main', 'after' => str_repeat('a', 40)], JSON_THROW_ON_ERROR);
    $validSig = 'sha256='.hash_hmac('sha256', $payload, $secret);

    // Bad GitHub signature rejected
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'push',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=deadbeef',
    ], $payload)->assertForbidden();

    // Non-push GitHub event ignored (200)
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'ping',
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
    ], $payload)->assertOk()->assertJson(['ignored' => true]);

    // Branch deletion event ignored (200)
    $deletePayload = json_encode(['ref' => 'refs/heads/main', 'deleted' => true, 'after' => str_repeat('0', 40)], JSON_THROW_ON_ERROR);
    $deleteSig = 'sha256='.hash_hmac('sha256', $deletePayload, $secret);
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'push',
        'HTTP_X_HUB_SIGNATURE_256' => $deleteSig,
    ], $deletePayload)->assertOk()->assertJson(['ignored' => true]);

    // Valid GitHub signature on non-matching branch ignored (200)
    $otherPayload = json_encode(['ref' => 'refs/heads/feature/test', 'after' => str_repeat('b', 40)], JSON_THROW_ON_ERROR);
    $otherSig = 'sha256='.hash_hmac('sha256', $otherPayload, $secret);
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'push',
        'HTTP_X_HUB_SIGNATURE_256' => $otherSig,
    ], $otherPayload)->assertOk()->assertJson(['ignored' => true]);

    Queue::assertNotPushed(RunGitDeploymentJob::class);

    // Valid GitHub push queues deployment (202 Accepted)
    $deliveryId = 'deliv-'.bin2hex(random_bytes(4));
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'push',
        'HTTP_X_GITHUB_DELIVERY' => $deliveryId,
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
    ], $payload)
        ->assertStatus(202)
        ->assertJson(['accepted' => true, 'branch' => 'main', 'status' => DeploymentStatus::Queued->value]);

    // Replaying the exact same signed delivery UUID is deduplicated (200 ignored)
    $this->call('POST', '/webhooks/system/git/github', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITHUB_EVENT' => 'push',
        'HTTP_X_GITHUB_DELIVERY' => $deliveryId,
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
    ], $payload)->assertOk()->assertJson(['ignored' => true]);

    // Mark first deployment completed so next GitLab test isn't blocked by in-flight guard
    SystemGitDeployment::query()->update(['status' => DeploymentStatus::Active->value]);

    // Valid GitLab Push Hook queues deployment (202 Accepted)
    $this->call('POST', '/webhooks/system/git/gitlab', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_GITLAB_EVENT' => 'Push Hook',
        'HTTP_X_GITLAB_EVENT_UUID' => 'gl-'.bin2hex(random_bytes(4)),
        'HTTP_X_GITLAB_TOKEN' => $secret,
    ], $payload)
        ->assertStatus(202)
        ->assertJson(['accepted' => true]);

    Queue::assertPushed(RunGitDeploymentJob::class, 2);
    expect(SystemGitDeployment::query()->where('trigger_type', DeploymentTrigger::Webhook)->count())->toBe(2);
});

it('restricts /admin/git-deployments and manual Git deployment triggers strictly to super-admin', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleName::SuperAdmin->value);

    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);

    $user = User::factory()->create();
    $user->assignRole(RoleName::User->value);

    app(GitSettings::class)->save(['enabled' => true]);

    // Non-super-admin cannot trigger manual deploy action
    expect(fn () => app(TriggerGitDeploymentAction::class)->execute($admin, DeploymentTrigger::Manual))
        ->toThrow(AuthorizationException::class);

    // Regular admin gets 403 on Filament /admin/git-deployments
    $this->actingAs($admin)->get('/admin/git-deployments')->assertForbidden();
    $this->actingAs($user)->get('/admin/git-deployments')->assertForbidden();

    // Super Admin can access /admin/git-deployments cleanly
    $this->actingAs($superAdmin)
        ->get('/admin/git-deployments')
        ->assertOk()
        ->assertSee('Universal Git Deployment Manager');
});
