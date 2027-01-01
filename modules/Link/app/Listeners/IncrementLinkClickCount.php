<?php

declare(strict_types=1);

namespace Modules\Link\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Events\LinkClicked;

final class IncrementLinkClickCount implements ShouldQueue
{
    public function __construct(
        private readonly LinkRepository $links,
    ) {}

    public function handle(LinkClicked $event): void
    {
        $this->links->incrementClicks($event->linkId);
    }
}
