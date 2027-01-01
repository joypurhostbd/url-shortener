<?php

declare(strict_types=1);

namespace Modules\BioPage\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\BioPage\Actions\ReorderBioBlocksAction;
use Modules\BioPage\Actions\SaveBioBlockAction;
use Modules\BioPage\Data\BioThemeData;
use Modules\BioPage\Enums\BioBlockType;
use Modules\BioPage\Enums\BioButtonStyle;
use Modules\BioPage\Models\BioBlock;
use Modules\BioPage\Models\BioPage;

class BioPageEditor extends Component
{
    use WithFileUploads;

    public string $publicId;

    public string $title = '';

    public string $bio = '';

    public bool $is_published = true;

    public string $seo_title = '';

    public string $seo_description = '';

    public ?TemporaryUploadedFile $avatar = null;

    // Theme fields
    public string $preset = 'midnight';

    public string $background_color = '#0F172A';

    public string $gradient_end_color = '#1E1B4B';

    public bool $use_gradient = true;

    public string $card_color = '#1E293B';

    public string $text_color = '#F8FAFC';

    public string $button_color = '#4F46E5';

    public string $button_text_color = '#FFFFFF';

    public string $button_style = 'rounded';

    // New block fields
    public string $block_type = 'link';

    public string $block_label = '';

    public string $block_url = '';

    public string $block_content = '';

    public string $block_platform = 'website';

    public ?string $flashMessage = null;

    public function mount(string $publicId): void
    {
        $this->publicId = $publicId;
        $page = $this->resolveAuthorizedPage();

        $this->title = $page->title;
        $this->bio = $page->bio ?? '';
        $this->is_published = $page->is_published;
        $this->seo_title = $page->seo_title ?? '';
        $this->seo_description = $page->seo_description ?? '';

        $theme = $page->themeData();
        $this->applyThemeProperties($theme);
    }

    public function applyPreset(string $preset): void
    {
        $this->applyThemeProperties(BioThemeData::forPreset($preset));
    }

    public function saveProfile(): void
    {
        $page = $this->resolveAuthorizedPage();

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'gradient_end_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'card_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'button_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'button_text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $avatarPath = $page->avatar_path;

        if ($this->avatar instanceof TemporaryUploadedFile) {
            $disk = (string) config('biopage.avatar_disk', 'public');
            $dir = (string) config('biopage.avatar_directory', 'bio-avatars');

            if ($avatarPath !== null && $avatarPath !== '') {
                Storage::disk($disk)->delete($avatarPath);
            }

            $ext = strtolower($this->avatar->getClientOriginalExtension() ?: 'png');
            $stored = $this->avatar->storeAs($dir, (string) Str::ulid().'.'.$ext, $disk);
            $avatarPath = is_string($stored) ? $stored : $avatarPath;
            $this->avatar = null;
        }

        $theme = $this->currentTheme();

        $page->update([
            'title' => trim($this->title),
            'bio' => $this->bio !== '' ? trim($this->bio) : null,
            'avatar_path' => $avatarPath,
            'is_published' => $this->is_published,
            'seo_title' => $this->seo_title !== '' ? trim($this->seo_title) : null,
            'seo_description' => $this->seo_description !== '' ? trim($this->seo_description) : null,
            'theme' => $theme->toArray(),
        ]);

        $this->flashMessage = 'Profile and theme saved.';
    }

    public function addBlock(SaveBioBlockAction $saver): void
    {
        $page = $this->resolveAuthorizedPage();
        $user = $this->authenticatedUser();
        $type = BioBlockType::from($this->block_type);

        $data = match ($type) {
            BioBlockType::Link => [
                'label' => trim($this->block_label) !== '' ? trim($this->block_label) : 'Visit Link',
                'url' => trim($this->block_url),
            ],
            BioBlockType::Social => [
                'platform' => trim($this->block_platform) !== '' ? trim($this->block_platform) : 'Social',
                'label' => trim($this->block_label) !== '' ? trim($this->block_label) : ucfirst($this->block_platform),
                'url' => trim($this->block_url),
            ],
            BioBlockType::Heading => [
                'text' => trim($this->block_label) !== '' ? trim($this->block_label) : 'Featured',
            ],
            BioBlockType::Text => [
                'content' => trim($this->block_content),
            ],
            BioBlockType::Image => [
                'url' => trim($this->block_url),
                'alt' => trim($this->block_label),
            ],
            BioBlockType::Video => [
                'url' => trim($this->block_url),
                'label' => trim($this->block_label),
            ],
            BioBlockType::Contact => [
                'label' => trim($this->block_label) !== '' ? trim($this->block_label) : 'Contact Me',
                'contact_value' => trim($this->block_content),
            ],
            BioBlockType::Divider => [],
        };

        $saver->execute($user, $page, $type, $data);

        $this->reset(['block_label', 'block_url', 'block_content']);
        $this->flashMessage = 'Block added to Bio page.';
    }

    public function moveBlock(string $blockPublicId, string $direction, ReorderBioBlocksAction $reorder): void
    {
        $page = $this->resolveAuthorizedPage();
        $reorder->move($this->authenticatedUser(), $page, $blockPublicId, $direction);
    }

    public function toggleBlock(string $blockPublicId): void
    {
        $page = $this->resolveAuthorizedPage();
        $block = BioBlock::query()
            ->where('bio_page_id', $page->id)
            ->where('public_id', $blockPublicId)
            ->firstOrFail();

        $block->update(['is_active' => ! $block->is_active]);
    }

    public function deleteBlock(string $blockPublicId): void
    {
        $page = $this->resolveAuthorizedPage();
        BioBlock::query()
            ->where('bio_page_id', $page->id)
            ->where('public_id', $blockPublicId)
            ->delete();
    }

    public function render(): View
    {
        $page = $this->resolveAuthorizedPage()->load('blocks');

        return view('biopage::livewire.bio-page-editor', [
            'page' => $page,
            'theme' => $this->currentTheme(),
            'blockTypes' => BioBlockType::cases(),
            'buttonStyles' => BioButtonStyle::cases(),
            'presets' => array_keys(BioThemeData::presets()),
        ]);
    }

    private function applyThemeProperties(BioThemeData $theme): void
    {
        $this->preset = $theme->preset;
        $this->background_color = $theme->backgroundColor;
        $this->gradient_end_color = $theme->gradientEndColor;
        $this->use_gradient = $theme->useGradient;
        $this->card_color = $theme->cardColor;
        $this->text_color = $theme->textColor;
        $this->button_color = $theme->buttonColor;
        $this->button_text_color = $theme->buttonTextColor;
        $this->button_style = $theme->buttonStyle->value;
    }

    private function currentTheme(): BioThemeData
    {
        return new BioThemeData(
            preset: $this->preset,
            backgroundColor: $this->background_color,
            gradientEndColor: $this->gradient_end_color,
            useGradient: $this->use_gradient,
            cardColor: $this->card_color,
            textColor: $this->text_color,
            buttonColor: $this->button_color,
            buttonTextColor: $this->button_text_color,
            buttonStyle: BioButtonStyle::tryFrom($this->button_style) ?? BioButtonStyle::Rounded,
        );
    }

    private function resolveAuthorizedPage(): BioPage
    {
        $page = BioPage::query()->where('public_id', $this->publicId)->firstOrFail();

        Gate::forUser($this->authenticatedUser())->authorize('update', $page);

        return $page;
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
