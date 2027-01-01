<?php

declare(strict_types=1);

namespace Modules\Pixel\Filament\Resources\Pixels;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Pixel\Enums\PixelProvider;
use Modules\Pixel\Filament\Resources\Pixels\Pages\ListPixels;
use Modules\Pixel\Models\Pixel;
use UnitEnum;

/**
 * @extends resource<Pixel>
 */
class PixelResource extends Resource
{
    protected static ?string $model = Pixel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 40;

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
                TextColumn::make('provider')
                    ->badge()
                    ->formatStateUsing(static fn (PixelProvider $state): string => $state->label()),
                TextColumn::make('pixel_id')->fontFamily('mono')->searchable(),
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
            'index' => ListPixels::route('/'),
        ];
    }
}
