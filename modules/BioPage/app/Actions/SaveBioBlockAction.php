<?php

declare(strict_types=1);

namespace Modules\BioPage\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\BioPage\Enums\BioBlockType;
use Modules\BioPage\Models\BioBlock;
use Modules\BioPage\Models\BioPage;
use Modules\Moderation\Contracts\UrlSafetyChecker;

final class SaveBioBlockAction
{
    public function __construct(
        private readonly UrlSafetyChecker $urlSafety,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function execute(
        User $actor,
        BioPage $page,
        BioBlockType $type,
        array $data,
        ?string $blockPublicId = null,
    ): BioBlock {
        Gate::forUser($actor)->authorize('update', $page);

        if (in_array($type, [BioBlockType::Link, BioBlockType::Social, BioBlockType::Image, BioBlockType::Video], true)) {
            $url = trim((string) ($data['url'] ?? ''));
            $result = $this->urlSafety->check($url);

            if (! $result->allowed) {
                throw ValidationException::withMessages([
                    'block_url' => $result->reason ?? 'The provided block URL is not permitted.',
                ]);
            }

            $data['url'] = $url;
        }

        if ($blockPublicId !== null) {
            $block = BioBlock::query()
                ->where('bio_page_id', $page->id)
                ->where('public_id', $blockPublicId)
                ->firstOrFail();

            $block->update([
                'type' => $type,
                'data' => $data,
            ]);

            return $block->refresh();
        }

        $maxOrder = (int) BioBlock::query()->where('bio_page_id', $page->id)->max('sort_order');

        return BioBlock::query()->create([
            'bio_page_id' => $page->id,
            'type' => $type,
            'data' => $data,
            'sort_order' => $maxOrder + 1,
            'is_active' => true,
        ]);
    }
}
