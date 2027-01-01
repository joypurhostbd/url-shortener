<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Campaign\Actions\AttachLinkToCampaignAction;
use Modules\Campaign\Actions\CreateCampaignAction;
use Modules\Campaign\Enums\RotatorMode;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('serves public campaign hub, rotates sequential and weighted links, and enforces ownership', function (): void {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();

    $linkCreator = app(CreateShortLinkAction::class);
    $linkA = $linkCreator->execute(new CreateLinkData(
        originalUrl: 'https://example.org/variant-a',
        userId: $owner->id,
        customSlug: 'camp-a',
        title: 'Variant A',
    ));
    $linkB = $linkCreator->execute(new CreateLinkData(
        originalUrl: 'https://example.org/variant-b',
        userId: $owner->id,
        customSlug: 'camp-b',
        title: 'Variant B',
    ));

    $campaign = app(CreateCampaignAction::class)->execute(
        user: $owner,
        name: 'Spring Cloud Launch',
        slug: 'spring-launch',
        description: 'All Spring 2027 hosting offers.',
        isPublic: true,
        rotatorEnabled: true,
        rotatorMode: RotatorMode::Sequential,
    );

    $attacher = app(AttachLinkToCampaignAction::class);
    $attacher->execute($owner, $campaign, $linkA->id, 1);
    $attacher->execute($owner, $campaign, $linkB->id, 1);

    // Outsider cannot attach links to owner's campaign
    expect(fn () => $attacher->execute($outsider, $campaign, $linkA->id, 1))
        ->toThrow(AuthorizationException::class);

    // Public campaign hub renders both links
    $this->get('/c/spring-launch')
        ->assertOk()
        ->assertSee('Spring Cloud Launch')
        ->assertSee('Variant A')
        ->assertSee('Variant B');

    $defaultDomain = app(DomainResolver::class)->defaultDomain();
    $shortUrlA = $defaultDomain->shortUrl('camp-a');
    $shortUrlB = $defaultDomain->shortUrl('camp-b');

    // Sequential round-robin rotator alternates A -> B -> A through the short links
    $this->get('/r/spring-launch')->assertRedirect($shortUrlA);
    $this->get('/r/spring-launch')->assertRedirect($shortUrlB);
    $this->get('/r/spring-launch')->assertRedirect($shortUrlA);

    // Weighted mode resolves validly
    $weightedCampaign = app(CreateCampaignAction::class)->execute(
        user: $owner,
        name: 'Weighted Split',
        slug: 'weighted-split',
        isPublic: false,
        rotatorEnabled: true,
        rotatorMode: RotatorMode::Weighted,
    );
    $attacher->execute($owner, $weightedCampaign, $linkA->id, 70);
    $attacher->execute($owner, $weightedCampaign, $linkB->id, 30);

    // Non-public campaign hub returns 404
    $this->get('/c/weighted-split')->assertNotFound();

    // Rotator still routes to one of the two short links
    $rotatorResponse = $this->get('/r/weighted-split');
    $rotatorResponse->assertStatus(302);
    expect($rotatorResponse->headers->get('Location'))
        ->toBeIn([$shortUrlA, $shortUrlB]);

    // Campaign manager & analytics access control
    $this->actingAs($owner)->get('/campaigns')->assertOk()->assertSee('Spring Cloud Launch');
    $this->actingAs($owner)->get('/campaigns/'.$campaign->public_id.'/analytics')->assertOk();
    $this->actingAs($outsider)->get('/campaigns/'.$campaign->public_id.'/analytics')->assertForbidden();
});
