<?php

declare(strict_types=1);

namespace Modules\Link\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Link\Contracts\LinkRepository;

final class IncrementLinkClickCountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $linkId,
    ) {}

    public function handle(LinkRepository $links): void
    {
        $links->incrementClicks($this->linkId);
    }
}
