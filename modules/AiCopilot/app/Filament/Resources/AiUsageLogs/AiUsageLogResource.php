<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Filament\Resources\AiUsageLogs;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Filament\Resources\AiUsageLogs\Pages\ListAiUsageLogs;
use Modules\AiCopilot\Models\AiUsageLog;
use UnitEnum;

/**
 * @extends resource<AiUsageLog>
 */
class AiUsageLogResource extends Resource
{
    protected static ?string $model = AiUsageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Developer & AI';

    protected static ?string $navigationLabel = 'AI Usage Logs';

    protected static ?int $navigationSort = 30;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('feature')
                    ->badge()
                    ->formatStateUsing(static fn (AiFeature $state): string => $state->label()),
                TextColumn::make('provider')
                    ->badge()
                    ->formatStateUsing(static fn (AiProviderDriver $state): string => $state->label()),
                TextColumn::make('model')->fontFamily('mono'),
                TextColumn::make('credits_cost')->label('Credits')->numeric()->sortable(),
                TextColumn::make('duration_ms')->label('Latency (ms)')->numeric(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiUsageLogs::route('/'),
        ];
    }
}
