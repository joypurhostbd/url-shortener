<?php

declare(strict_types=1);

namespace Modules\Splash\Filament\Resources\SplashPages;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Splash\Enums\SplashKind;
use Modules\Splash\Filament\Resources\SplashPages\Pages\ListSplashPages;
use Modules\Splash\Models\SplashPage;
use UnitEnum;

/**
 * @extends resource<SplashPage>
 */
class SplashPageResource extends Resource
{
    protected static ?string $model = SplashPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 45;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('kind')
                    ->badge()
                    ->formatStateUsing(static fn (SplashKind $state): string => $state->label()),
                TextColumn::make('headline')->limit(40),
                TextColumn::make('countdown_seconds')->label('Countdown (s)')->numeric(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSplashPages::route('/'),
        ];
    }
}
