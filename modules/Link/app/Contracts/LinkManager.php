<?php

declare(strict_types=1);

namespace Modules\Link\Contracts;

use App\Models\User;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\LinkData;
use Modules\Link\Data\UpdateLinkData;

interface LinkManager
{
    public function create(CreateLinkData $data): LinkData;

    public function update(User $actor, string $publicId, UpdateLinkData $data): LinkData;

    public function delete(User $actor, string $publicId): void;
}
