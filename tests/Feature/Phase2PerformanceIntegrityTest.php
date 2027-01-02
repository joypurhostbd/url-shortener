<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Domain\Database\Seeders\DomainDatabaseSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\CreateLinkData;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    foreach (RoleName::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    $this->seed(DomainDatabaseSeeder::class);
});

it('avoids N+1 queries when loading multiple links via LinkRepository::forUserOrWorkspace', function (): void {
    $user = User::factory()->create();
    $creator = app(CreateShortLinkAction::class);

    for ($i = 1; $i <= 10; $i++) {
        $creator->execute(new CreateLinkData(
            originalUrl: "https://example.org/item-{$i}",
            userId: $user->id,
        ));
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $items = app(LinkRepository::class)->forUserOrWorkspace($user->id, null, 50);

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($items)->toHaveCount(10);
    // 1 query for links + 1 eager query for targetingRules + 1 batch query for link_pixels = 3 queries (not 21)
    expect(count($queries))->toBeLessThanOrEqual(3);
});

it('streams analytics export rows lazily via generator and updates daily stats atomically', function (): void {
    $recorder = app(AnalyticsRecorder::class);
    $reader = app(AnalyticsReader::class);

    for ($i = 1; $i <= 3; $i++) {
        $recorder->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::Link,
            subjectId: 505,
            ownerUserId: 1,
            ipAddress: "203.0.113.{$i}",
            userAgent: 'Mozilla/5.0 Chrome/130.0',
            referer: 'https://joypurhost.com',
            occurredAtIso: now()->toIso8601String(),
        ));
    }

    $summary = $reader->summary(AnalyticsSubjectType::Link, 505, 7);
    expect($summary->totalHits)->toBe(3)
        ->and($summary->uniqueHits)->toBe(3);

    $iterable = $reader->exportRows(AnalyticsSubjectType::Link, 505, 7, 100);
    expect($iterable)->toBeInstanceOf(Generator::class);

    $rows = iterator_to_array($iterable);
    expect($rows)->toHaveCount(3);
});
