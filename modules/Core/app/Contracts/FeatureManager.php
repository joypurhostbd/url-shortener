<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Modules\Core\Enums\Feature;

interface FeatureManager
{
    public function enabled(Feature $feature): bool;

    public function enable(Feature $feature): void;

    public function disable(Feature $feature): void;

    /**
     * Return all feature flags and their current boolean states.
     *
     * @return array<string, bool>
     */
    public function all(): array;
}
