<?php

declare(strict_types=1);

namespace Modules\Developer\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ApiKeyManager extends Component
{
    public string $name = '';

    public ?string $plainTextToken = null;

    public ?string $flashMessage = null;

    public function createToken(): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $maxTokens = max(1, (int) config('developer.max_tokens_per_user', 20));
        if ($user->tokens()->count() >= $maxTokens) {
            throw ValidationException::withMessages([
                'name' => "You have reached the maximum of {$maxTokens} active API keys.",
            ]);
        }

        $token = $user->createToken(trim($this->name), ['links:read', 'links:write', 'hooks:write']);
        $this->plainTextToken = $token->plainTextToken;
        $this->name = '';
        $this->flashMessage = 'API key created. Copy it now — it will not be shown again.';
    }

    public function revokeToken(int $tokenId): void
    {
        $user = $this->authenticatedUser();
        $user->tokens()->whereKey($tokenId)->delete();
        $this->flashMessage = 'API key revoked.';
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();

        return view('developer::livewire.api-key-manager', [
            'tokens' => $user->tokens()->latest('id')->get(),
            'apiBaseUrl' => rtrim((string) config('app.url'), '/').'/api/v1',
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
