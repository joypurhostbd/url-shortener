<?php

declare(strict_types=1);

namespace Modules\Analytics\Providers;

use Illuminate\Contracts\Foundation\Application;
use Livewire\Livewire;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Contracts\CsvExporter;
use Modules\Analytics\Contracts\GeoIpResolver;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Contracts\UserAgentParser;
use Modules\Analytics\Livewire\SubjectStats;
use Modules\Analytics\Services\EloquentAnalyticsReader;
use Modules\Analytics\Services\MatomoUserAgentParser;
use Modules\Analytics\Services\MaxMindGeoIpResolver;
use Modules\Analytics\Services\QueuedAnalyticsRecorder;
use Modules\Analytics\Services\RegistrySubjectAuthorizer;
use Modules\Analytics\Support\CsvExportResponder;
use Nwidart\Modules\Support\ModuleServiceProvider;

class AnalyticsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Analytics';

    protected string $nameLower = 'analytics';

    /**
     * @var list<class-string>
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(
            GeoIpResolver::class,
            static fn (Application $app): GeoIpResolver => new MaxMindGeoIpResolver(
                databasePath: (string) config('analytics.maxmind_db_path', ''),
            ),
        );

        $this->app->singleton(UserAgentParser::class, MatomoUserAgentParser::class);
        $this->app->singleton(AnalyticsRecorder::class, QueuedAnalyticsRecorder::class);
        $this->app->singleton(AnalyticsReader::class, EloquentAnalyticsReader::class);
        $this->app->singleton(CsvExporter::class, CsvExportResponder::class);
        $this->app->singleton(SubjectAuthorizer::class, RegistrySubjectAuthorizer::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('analytics::subject-stats', SubjectStats::class);
    }
}
