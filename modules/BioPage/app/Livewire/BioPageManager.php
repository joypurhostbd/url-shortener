<?php

declare(strict_types=1);

namespace Modules\BioPage\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\BioPage\Actions\CreateBioPageAction;
use Modules\BioPage\Actions\DeleteBioPageAction;
use Modules\BioPage\Data\BioThemeData;
use Modules\BioPage\Models\BioPage;

class BioPageManager extends Component
{
    use WithPagination;

    public string $slug = '';

    public string $title = '';

    public string $bio = '';

    public string $preset = 'midnight';

    public ?string $flashMessage = null;

    public function createPage(CreateBioPageAction $creator): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'slug' => ['required', 'string', 'min:3', 'max:100'],
            'title' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
            'preset' => ['required', 'string'],
        ]);

        $creator->execute(
            user: $user,
            slug: $this->slug,
            title: $this->title,
            bio: $this->bio !== '' ? $this->bio : null,
            theme: BioThemeData::forPreset($this->preset),
        );

        $this->reset(['slug', 'title', 'bio']);
        $this->flashMessage = 'Bio page created! Click Edit to customize theme and add links.';
    }

    public function deletePage(string $publicId, DeleteBioPageAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Bio page deleted.';
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();

        $pages = BioPage::query()
            ->where('user_id', $user->id)
            ->withCount('blocks')
            ->latest('id')
            ->paginate(12);

        return view('biopage::livewire.bio-page-manager', [
            'pages' => $pages,
            'presets' => array_keys(BioThemeData::presets()),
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
