<?php

declare(strict_types=1);

namespace Modules\Link\Services;

use App\Models\User;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\DeleteShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Contracts\LinkManager;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\LinkData;
use Modules\Link\Data\UpdateLinkData;

final class DefaultLinkManager implements LinkManager
{
    public function __construct(
        private readonly CreateShortLinkAction $creator,
        private readonly UpdateShortLinkAction $updater,
        private readonly DeleteShortLinkAction $deleter,
    ) {}

    public function create(CreateLinkData $data): LinkData
    {
        return $this->creator->execute($data);
    }

    public function update(User $actor, string $publicId, UpdateLinkData $data): LinkData
    {
        return $this->updater->execute($actor, $publicId, $data);
    }

    public function delete(User $actor, string $publicId): void
    {
        $this->deleter->execute($actor, $publicId);
    }
}
