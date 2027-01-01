<?php

declare(strict_types=1);

namespace Modules\Pixel\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Pixel\Actions\CreatePixelAction;
use Modules\Pixel\Actions\DeletePixelAction;
use Modules\Pixel\Enums\PixelProvider;
use Modules\Pixel\Models\Pixel;
use Modules\Team\Contracts\WorkspaceContext;

class PixelManager extends Component
{
    public string $name = '';

    public string $provider = 'meta';

    public string $pixel_id = '';

    public ?string $flashMessage = null;

    public function createPixel(CreatePixelAction $creator, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'provider' => ['required', 'string'],
            'pixel_id' => ['required', 'string', 'max:128'],
        ]);

        $creator->execute(
            user: $user,
            name: $this->name,
            provider: PixelProvider::from($this->provider),
            pixelId: $this->pixel_id,
            workspaceId: $workspace->id,
        );

        $this->reset(['name', 'pixel_id']);
        $this->flashMessage = 'Tracking pixel saved.';
    }

    public function deletePixel(string $publicId, DeletePixelAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Tracking pixel deleted.';
    }

    public function render(WorkspaceContext $context): View
    {
        $user = $this->authenticatedUser();
        $workspace = $context->currentFor($user);

        $pixels = Pixel::query()
            ->where(static function ($query) use ($user, $workspace): void {
                $query->where('user_id', $user->id)
                    ->orWhere('workspace_id', $workspace->id);
            })
            ->latest('id')
            ->get();

        return view('pixel::livewire.pixel-manager', [
            'pixels' => $pixels,
            'providers' => PixelProvider::cases(),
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
