<?php

declare(strict_types=1);

namespace Modules\Link\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Link\Data\LinkData;

final class LinkCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LinkData $link,
    ) {}
}
