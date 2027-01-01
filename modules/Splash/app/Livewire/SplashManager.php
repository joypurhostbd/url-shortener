<?php

declare(strict_types=1);

namespace Modules\Splash\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Splash\Actions\CreateSplashPageAction;
use Modules\Splash\Actions\DeleteSplashPageAction;
use Modules\Splash\Enums\OverlayType;
use Modules\Splash\Enums\SplashKind;
use Modules\Splash\Models\SplashPage;
use Modules\Team\Contracts\WorkspaceContext;

class SplashManager extends Component
{
    public string $name = '';

    public string $kind = 'splash';

    public string $overlay_type = 'message';

    public string $headline = '';

    public string $message = '';

    public string $cta_label = '';

    public string $cta_url = '';

    public int $countdown_seconds = 5;

    public string $brand_color = '#4F46E5';

    public string $coupon_code = '';

    public ?string $flashMessage = null;

    public function createSplash(CreateSplashPageAction $creator, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', 'in:splash,overlay'],
            'headline' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:1000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'url', 'max:2048'],
            'countdown_seconds' => ['required', 'integer', 'min:0', 'max:60'],
            'brand_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $config = [];
        if ($this->kind === 'overlay' && $this->overlay_type === 'coupon' && trim($this->coupon_code) !== '') {
            $config['coupon_code'] = trim($this->coupon_code);
        }

        $creator->execute(
            user: $user,
            name: $this->name,
            kind: SplashKind::from($this->kind),
            headline: $this->headline,
            message: $this->message !== '' ? $this->message : null,
            overlayType: OverlayType::tryFrom($this->overlay_type),
            ctaLabel: $this->cta_label !== '' ? $this->cta_label : null,
            ctaUrl: $this->cta_url !== '' ? $this->cta_url : null,
            countdownSeconds: $this->countdown_seconds,
            brandColor: $this->brand_color,
            config: $config,
            workspaceId: $workspace->id,
        );

        $this->reset(['name', 'headline', 'message', 'cta_label', 'cta_url', 'coupon_code']);
        $this->flashMessage = 'Splash / Overlay page created.';
    }

    public function deleteSplash(string $publicId, DeleteSplashPageAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Splash / Overlay page deleted.';
    }

    public function render(WorkspaceContext $context): View
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $pages = SplashPage::query()
            ->where(static function ($query) use ($user, $workspace): void {
                $query->where('user_id', $user->id)
                    ->orWhere('workspace_id', $workspace->id);
            })
            ->latest('id')
            ->get();

        return view('splash::livewire.splash-manager', [
            'pages' => $pages,
            'overlayTypes' => OverlayType::cases(),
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
