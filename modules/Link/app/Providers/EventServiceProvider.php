<?php

declare(strict_types=1);

namespace Modules\Link\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Link\Events\LinkClicked;
use Modules\Link\Listeners\IncrementLinkClickCount;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, list<class-string>>
     */
    protected $listen = [
        LinkClicked::class => [
            IncrementLinkClickCount::class,
        ],
    ];

    protected static $shouldDiscoverEvents = false;
}
