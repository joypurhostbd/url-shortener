<?php

declare(strict_types=1);

namespace Modules\Appearance\Contracts;

use App\Models\User;
use Modules\Appearance\Data\AdSlotData;
use Modules\Appearance\Data\ThemeData;
use Modules\Appearance\Enums\ColorScheme;

interface ThemeResolver
{
    public function activeTheme(): ThemeData;

    public function activeScheme(): ColorScheme;

    public function renderStyleBlock(): string;

    public function resolveAdSlot(string $placement, ?User $viewer = null): ?AdSlotData;

    public function flushCache(): void;
}
