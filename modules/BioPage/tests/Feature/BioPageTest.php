<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\BioPage\Actions\CreateBioPageAction;
use Modules\BioPage\Actions\DeleteBioPageAction;
use Modules\BioPage\Actions\ReorderBioBlocksAction;
use Modules\BioPage\Actions\SaveBioBlockAction;
use Modules\BioPage\Enums\BioBlockType;
use Modules\BioPage\Livewire\BioPageEditor;
use Modules\BioPage\Livewire\BioPageManager;

it('creates bio pages, manages and reorders blocks, renders /@slug, and tracks views and outbound clicks', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $page = app(CreateBioPageAction::class)->execute(
        user: $owner,
        slug: 'joypurhost-team',
        title: 'JoypurHost Official',
        bio: 'Web Hosting, VPS & Cloud in Bangladesh',
    );

    // Duplicate handle rejected
    expect(fn () => app(CreateBioPageAction::class)->execute($owner, 'joypurhost-team', 'Dup'))
        ->toThrow(ValidationException::class);

    $blockSaver = app(SaveBioBlockAction::class);

    // Unsafe block URL rejected by Moderation
    expect(fn () => $blockSaver->execute($owner, $page, BioBlockType::Link, [
        'label' => 'Bad',
        'url' => 'http://127.0.0.1/secret',
    ]))->toThrow(ValidationException::class);

    $first = $blockSaver->execute($owner, $page, BioBlockType::Link, [
        'label' => 'Cloud VPS',
        'url' => 'https://joypurhost.com/vps',
    ]);

    $second = $blockSaver->execute($owner, $page, BioBlockType::Social, [
        'platform' => 'facebook',
        'label' => 'Follow on Facebook',
        'url' => 'https://facebook.com/joypurhost',
    ]);

    // Reorder: move second block up
    app(ReorderBioBlocksAction::class)->move($owner, $page, $second->public_id, 'up');

    $orderedIds = $page->blocks()->pluck('public_id')->all();
    expect($orderedIds)->toBe([$second->public_id, $first->public_id]);

    // Public profile renders cleanly and increments views + analytics
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36',
    ])->get('/@joypurhost-team')
        ->assertOk()
        ->assertSee('JoypurHost Official')
        ->assertSee('Cloud VPS')
        ->assertSee('Follow on Facebook');

    expect($page->refresh()->views_count)->toBe(1);

    // Outbound block click increments block clicks and redirects
    $this->get(route('bio.outbound', ['slug' => $page->slug, 'blockPublicId' => $first->public_id]))
        ->assertRedirect('https://joypurhost.com/vps');

    expect($first->refresh()->clicks_count)->toBe(1)
        ->and(app(AnalyticsReader::class)->summary(AnalyticsSubjectType::BioPage, $page->id, 7)->totalHits)->toBeGreaterThanOrEqual(1);

    // Unpublished bio page returns 404
    $page->update(['is_published' => false]);
    $this->get('/@joypurhost-team')->assertNotFound();

    // Cross-user isolation
    $this->actingAs($intruder)
        ->get(route('bio.analytics', ['publicId' => $page->public_id]))
        ->assertForbidden();

    expect(fn () => app(DeleteBioPageAction::class)->execute($intruder, $page->public_id))
        ->toThrow(AuthorizationException::class);

    // Owner Livewire pages work
    $this->actingAs($owner);
    $this->get(route('bio.index'))->assertOk();
    $this->get(route('bio.edit', ['publicId' => $page->public_id]))->assertOk();

    Livewire::test(BioPageEditor::class, ['publicId' => $page->public_id])
        ->call('applyPreset', 'ocean')
        ->set('is_published', true)
        ->call('saveProfile')
        ->assertHasNoErrors();

    Livewire::test(BioPageManager::class)
        ->set('slug', 'second-bio')
        ->set('title', 'Second Bio')
        ->call('createPage')
        ->assertHasNoErrors()
        ->assertSee('Second Bio');
});
