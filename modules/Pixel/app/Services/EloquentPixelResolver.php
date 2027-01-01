<?php

declare(strict_types=1);

namespace Modules\Pixel\Services;

use Modules\Pixel\Contracts\PixelResolver;
use Modules\Pixel\Data\PixelData;
use Modules\Pixel\Models\Pixel;

final class EloquentPixelResolver implements PixelResolver
{
    public function __construct(
        private readonly PixelSnippetRenderer $renderer,
    ) {}

    /**
     * @param  list<int>  $pixelIds
     * @return list<PixelData>
     */
    public function resolveActiveByIds(array $pixelIds): array
    {
        if ($pixelIds === []) {
            return [];
        }

        return array_values(
            Pixel::query()
                ->whereIn('id', $pixelIds)
                ->where('is_active', true)
                ->get()
                ->map(static fn (Pixel $pixel): PixelData => $pixel->toData())
                ->all(),
        );
    }

    /**
     * @return list<PixelData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array
    {
        return array_values(
            Pixel::query()
                ->where('is_active', true)
                ->where(static function ($query) use ($userId, $workspaceId): void {
                    $query->where('user_id', $userId);
                    if ($workspaceId !== null) {
                        $query->orWhere('workspace_id', $workspaceId);
                    }
                })
                ->orderBy('name')
                ->get()
                ->map(static fn (Pixel $pixel): PixelData => $pixel->toData())
                ->all(),
        );
    }

    /**
     * @param  list<PixelData>  $pixels
     */
    public function renderHeadSnippets(array $pixels): string
    {
        return $this->renderer->renderAll($pixels);
    }
}
