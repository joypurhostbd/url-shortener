<?php

declare(strict_types=1);

namespace Modules\BioPage\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\BioPage\Models\BioBlock;
use Modules\BioPage\Models\BioPage;

final class ReorderBioBlocksAction
{
    /**
     * Move a block up ('up') or down ('down') within a Bio Page atomically.
     *
     * @throws AuthorizationException
     */
    public function move(User $actor, BioPage $page, string $blockPublicId, string $direction): void
    {
        Gate::forUser($actor)->authorize('update', $page);

        DB::transaction(static function () use ($page, $blockPublicId, $direction): void {
            $blocks = BioBlock::query()
                ->where('bio_page_id', $page->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $index = $blocks->search(static fn (BioBlock $b): bool => $b->public_id === $blockPublicId);

            if (! is_int($index)) {
                return;
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

            if ($swapIndex < 0 || $swapIndex >= $blocks->count()) {
                return;
            }

            $ordered = $blocks->all();
            [$ordered[$index], $ordered[$swapIndex]] = [$ordered[$swapIndex], $ordered[$index]];

            foreach ($ordered as $position => $block) {
                BioBlock::query()->whereKey($block->id)->update(['sort_order' => $position + 1]);
            }
        });
    }
}
