<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;
use Modules\Team\Actions\AcceptInvitationAction;
use Modules\Team\Actions\CreateWorkspaceAction;
use Modules\Team\Actions\InviteMemberAction;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;
use Modules\Team\Enums\WorkspaceRole;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('creates personal and team workspaces and enforces hashed invitation lifecycle', function (): void {
    $owner = User::factory()->create(['email' => 'owner@example.com']);
    $editor = User::factory()->create(['email' => 'editor@example.com']);
    $viewer = User::factory()->create(['email' => 'viewer@example.com']);
    $outsider = User::factory()->create(['email' => 'outsider@example.com']);

    $context = app(WorkspaceContext::class);
    $personal = $context->currentFor($owner);
    expect($personal->isPersonal)->toBeTrue();

    $team = app(CreateWorkspaceAction::class)->execute($owner, 'JoypurHost Growth');
    expect($team->is_personal)->toBeFalse();

    // Invite editor
    $inviteResult = app(InviteMemberAction::class)->execute($owner, $team->id, 'editor@example.com', WorkspaceRole::Editor);
    $invitation = $inviteResult['invitation'];
    $rawToken = $inviteResult['token'];

    expect($invitation->token_hash)->not->toBe($rawToken)
        ->and($invitation->token_hash)->toBe(hash('sha256', $rawToken));

    // Wrong email cannot accept
    expect(fn () => app(AcceptInvitationAction::class)->execute($outsider, $rawToken))
        ->toThrow(ValidationException::class);

    // Correct user accepts
    $member = app(AcceptInvitationAction::class)->execute($editor, $rawToken);
    expect($member->role)->toBe(WorkspaceRole::Editor);

    // Replay is rejected
    expect(fn () => app(AcceptInvitationAction::class)->execute($editor, $rawToken))
        ->toThrow(ValidationException::class);

    // Invite viewer + test expired invitation rejection
    $expiredInvite = app(InviteMemberAction::class)->execute($owner, $team->id, 'viewer@example.com', WorkspaceRole::Viewer);
    $expiredInvite['invitation']->update(['expires_at' => now()->subHour()]);

    expect(fn () => app(AcceptInvitationAction::class)->execute($viewer, $expiredInvite['token']))
        ->toThrow(ValidationException::class);

    // Fresh viewer invite succeeds
    $freshViewerInvite = app(InviteMemberAction::class)->execute($owner, $team->id, 'viewer@example.com', WorkspaceRole::Viewer);
    app(AcceptInvitationAction::class)->execute($viewer, $freshViewerInvite['token']);

    // Role permissions matrix
    expect($context->canPerform($owner, $team->id, WorkspacePermission::ManageTeam))->toBeTrue()
        ->and($context->canPerform($editor, $team->id, WorkspacePermission::Edit))->toBeTrue()
        ->and($context->canPerform($editor, $team->id, WorkspacePermission::ManageTeam))->toBeFalse()
        ->and($context->canPerform($viewer, $team->id, WorkspacePermission::View))->toBeTrue()
        ->and($context->canPerform($viewer, $team->id, WorkspacePermission::Edit))->toBeFalse();

    // Editor cannot invite members
    expect(fn () => app(InviteMemberAction::class)->execute($editor, $team->id, 'another@example.com', WorkspaceRole::Viewer))
        ->toThrow(AuthorizationException::class);

    // Switching workspaces: member allowed, outsider blocked with 403
    $switched = $context->switchTo($editor, $team->public_id);
    expect($switched->id)->toBe($team->id);

    expect(fn () => $context->switchTo($outsider, $team->public_id))
        ->toThrow(AuthorizationException::class);
});

it('enforces workspace-scoped authorization on shared team links and renders /team page', function (): void {
    $owner = User::factory()->create();
    $editor = User::factory()->create(['email' => 'team-editor@example.com']);
    $viewer = User::factory()->create(['email' => 'team-viewer@example.com']);
    $outsider = User::factory()->create();

    $team = app(CreateWorkspaceAction::class)->execute($owner, 'Marketing Team');

    $inv1 = app(InviteMemberAction::class)->execute($owner, $team->id, $editor->email, WorkspaceRole::Editor);
    app(AcceptInvitationAction::class)->execute($editor, $inv1['token']);

    $inv2 = app(InviteMemberAction::class)->execute($owner, $team->id, $viewer->email, WorkspaceRole::Viewer);
    app(AcceptInvitationAction::class)->execute($viewer, $inv2['token']);

    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/workspace-promo',
        userId: $owner->id,
        workspaceId: $team->id,
        customSlug: 'team-promo',
    ));

    $updater = app(UpdateShortLinkAction::class);

    // Editor can update workspace link
    $updated = $updater->execute($editor, $link->publicId, new UpdateLinkData(
        originalUrl: 'https://example.org/workspace-promo-v2',
        title: 'Updated by Editor',
        status: LinkStatus::Active,
        redirectType: RedirectType::Temporary,
    ));
    expect($updated->title)->toBe('Updated by Editor');

    // Viewer cannot update workspace link
    expect(fn () => $updater->execute($viewer, $link->publicId, new UpdateLinkData(
        originalUrl: 'https://example.org/hijack',
        title: 'Viewer Edit',
        status: LinkStatus::Active,
        redirectType: RedirectType::Temporary,
    )))->toThrow(AuthorizationException::class);

    // Outsider cannot update workspace link
    expect(fn () => $updater->execute($outsider, $link->publicId, new UpdateLinkData(
        originalUrl: 'https://example.org/hijack',
        title: 'Outsider Edit',
        status: LinkStatus::Active,
        redirectType: RedirectType::Temporary,
    )))->toThrow(AuthorizationException::class);

    $this->actingAs($owner)->get('/team')->assertOk()->assertSee('Marketing Team');
});
