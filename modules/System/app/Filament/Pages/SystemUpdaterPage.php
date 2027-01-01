<?php

declare(strict_types=1);

namespace Modules\System\Filament\Pages;

use App\Enums\RoleName;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Modules\System\Actions\ApplySignedUpdateAction;
use Modules\System\Actions\CheckForUpdatesAction;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Data\ReleaseManifestData;
use Modules\System\Models\SystemUpdateLog;
use Modules\System\Services\SystemVersionResolver;
use UnitEnum;

class SystemUpdaterPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = '1-Click Updater';

    protected static ?string $title = 'Ed25519-Signed 1-Click Updater';

    protected static ?int $navigationSort = 96;

    protected static ?string $slug = 'system-updater';

    protected string $view = 'system::filament.updater';

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $availableManifest = null;

    public ?string $statusMessage = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(RoleName::SuperAdmin->value);
    }

    public function checkUpdates(CheckForUpdatesAction $checker): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasRole(RoleName::SuperAdmin->value), 403);

        $this->statusMessage = null;
        $this->availableManifest = null;

        try {
            $manifest = $checker->execute();
            $this->availableManifest = [
                'version' => $manifest->version,
                'download_url' => $manifest->downloadUrl,
                'sha256' => $manifest->sha256,
                'signature_ed25519' => $manifest->signatureEd25519,
                'min_php' => $manifest->minPhp,
                'release_notes' => $manifest->releaseNotes,
            ];
            Notification::make()->title("Verified update v{$manifest->version} available")->success()->send();
        } catch (\Throwable $e) {
            $this->statusMessage = $e->getMessage();
            Notification::make()->title('Update check')->body($e->getMessage())->warning()->send();
        }
    }

    public function applyUpdate(ApplySignedUpdateAction $applier): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasRole(RoleName::SuperAdmin->value), 403);

        if ($this->availableManifest === null) {
            Notification::make()->title('Check for updates first')->warning()->send();

            return;
        }

        try {
            $manifest = ReleaseManifestData::fromArray($this->availableManifest);
            $applier->execute($user, $manifest);
            $this->availableManifest = null;
            Notification::make()->title("Updated cleanly to v{$manifest->version}")->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Update failed / rolled back')->body($e->getMessage())->danger()->send();
        }
    }

    public function getIsConfiguredProperty(): bool
    {
        return app(ReleaseVerifier::class)->isConfigured();
    }

    public function getCurrentVersionProperty(): string
    {
        return app(SystemVersionResolver::class)->current();
    }

    /**
     * @return Collection<int, SystemUpdateLog>
     */
    public function getRecentLogsProperty(): Collection
    {
        return SystemUpdateLog::query()->latest('id')->limit(15)->get();
    }
}
