<?php

declare(strict_types=1);

namespace Modules\Pixel\Contracts;

use Modules\Pixel\Data\PixelData;

interface PixelResolver
{
    /**
     * @param  list<int>  $pixelIds
     * @return list<PixelData>
     */
    public function resolveActiveByIds(array $pixelIds): array;

    /**
     * @return list<PixelData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array;

    /**
     * Render vetted HTML script snippets for the given validated PixelData list.
     *
     * @param  list<PixelData>  $pixels
     */
    public function renderHeadSnippets(array $pixels): string;
}
