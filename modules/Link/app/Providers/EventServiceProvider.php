<?php

declare(strict_types=1);

namespace Modules\Link\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Link\Events\LinkClicked;
use Modules\Link\Listeners\IncrementLinkClickCount;
use Modules\Link\Listeners\RecordLinkAnalyticsHit;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, list<class-string>>
     */
    protected $listen = [
        LinkClicked::class => [
            IncrementLinkClickCount::class,
            RecordLinkAnalyticsHit::class,
        ],
    ];

    protected static $shouldDiscoverEvents = false;

    /**
     * Prevent Laravel's base EventServiceProvider from registering duplicate
     * SendEmailVerificationNotification listeners on every module boot.
     */
    protected function configureEmailVerification(): void {}
}
