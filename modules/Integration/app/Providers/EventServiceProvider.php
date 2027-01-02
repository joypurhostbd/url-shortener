<?php

declare(strict_types=1);

namespace Modules\Integration\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Integration\Listeners\DispatchLinkClickedWebhooks;
use Modules\Integration\Listeners\DispatchLinkCreatedWebhooks;
use Modules\Link\Events\LinkClicked;
use Modules\Link\Events\LinkCreated;

class EventServiceProvider extends ServiceProvider
{
    /** @var array<string, array<int, string>> */
    protected $listen = [
        LinkCreated::class => [
            DispatchLinkCreatedWebhooks::class,
        ],
        LinkClicked::class => [
            DispatchLinkClickedWebhooks::class,
        ],
    ];

    protected static $shouldDiscoverEvents = false;

    /**
     * Prevent Laravel's base EventServiceProvider from registering duplicate
     * SendEmailVerificationNotification listeners on every module boot.
     */
    protected function configureEmailVerification(): void {}
}
