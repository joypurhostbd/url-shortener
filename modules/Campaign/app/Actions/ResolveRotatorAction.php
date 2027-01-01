<?php

declare(strict_types=1);

namespace Modules\Campaign\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Campaign\Enums\RotatorMode;
use Modules\Campaign\Models\Campaign;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\LinkData;
use Modules\Link\Enums\LinkStatus;

final class ResolveRotatorAction
{
    public function __construct(
        private readonly LinkRepository $links,
    ) {}

    public function execute(Campaign $campaign): ?LinkData
    {
        $items = $campaign->items()->get();

        if ($items->isEmpty()) {
            return null;
        }

        $linkIds = array_values(array_map(static fn ($i): int => (int) $i->link_id, $items->all()));
        $resolvedMap = [];

        foreach ($this->links->findManyByIds($linkIds) as $link) {
            if ($link->status === LinkStatus::Active && ! $link->isExpired() && ! $link->hasReachedClickLimit()) {
                $resolvedMap[$link->id] = $link;
            }
        }

        $candidates = [];
        foreach ($items as $item) {
            if (isset($resolvedMap[$item->link_id])) {
                $candidates[] = [
                    'link' => $resolvedMap[$item->link_id],
                    'weight' => max(1, $item->weight),
                ];
            }
        }

        if ($candidates === []) {
            return null;
        }

        if ($campaign->rotator_mode === RotatorMode::Weighted) {
            $totalWeight = array_sum(array_column($candidates, 'weight'));
            $roll = random_int(1, $totalWeight);
            $cumulative = 0;

            foreach ($candidates as $candidate) {
                $cumulative += $candidate['weight'];
                if ($roll <= $cumulative) {
                    return $candidate['link'];
                }
            }

            return $candidates[0]['link'];
        }

        // Sequential round-robin with atomic cursor update
        $index = DB::transaction(static function () use ($campaign, $candidates): int {
            $fresh = Campaign::query()->whereKey($campaign->id)->lockForUpdate()->first();
            $cursor = $fresh instanceof Campaign ? $fresh->rotator_cursor : 0;
            $selected = $cursor % count($candidates);

            Campaign::query()
                ->whereKey($campaign->id)
                ->update(['rotator_cursor' => $cursor + 1]);

            return $selected;
        });

        return $candidates[$index]['link'];
    }
}
