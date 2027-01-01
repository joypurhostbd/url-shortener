<?php

declare(strict_types=1);

namespace Modules\System\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\System\Data\HealthCheckData;
use Modules\System\Services\SystemHealthAuditor;
use UnitEnum;

class SystemHealthPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'System Health';

    protected static ?string $title = 'System Health & Security Audit';

    protected static ?int $navigationSort = 95;

    protected static ?string $slug = 'system-health';

    protected string $view = 'system::filament.health';

    /**
     * @return list<HealthCheckData>
     */
    public function getChecksProperty(): array
    {
        return app(SystemHealthAuditor::class)->audit();
    }
}
