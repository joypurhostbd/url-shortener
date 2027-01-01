<?php

declare(strict_types=1);

namespace Modules\Campaign\Filament\Resources\Campaigns;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Campaign\Enums\RotatorMode;
use Modules\Campaign\Filament\Resources\Campaigns\Pages\ListCampaigns;
use Modules\Campaign\Models\Campaign;
use UnitEnum;

/**
 * @extends resource<Campaign>
 */
class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 35;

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
                TextColumn::make('slug')->fontFamily('mono')->searchable(),
                TextColumn::make('rotator_mode')
                    ->label('Rotator')
                    ->badge()
                    ->formatStateUsing(static fn (RotatorMode $state): string => $state->label()),
                IconColumn::make('is_public')->label('Public Hub')->boolean(),
                TextColumn::make('views_count')->label('Views')->numeric()->sortable(),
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
            'index' => ListCampaigns::route('/'),
        ];
    }
}
