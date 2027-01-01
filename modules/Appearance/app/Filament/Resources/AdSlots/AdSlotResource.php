<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\AdSlots;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Appearance\Filament\Resources\AdSlots\Pages\EditAdSlot;
use Modules\Appearance\Filament\Resources\AdSlots\Pages\ListAdSlots;
use Modules\Appearance\Models\AdSlot;
use UnitEnum;

/**
 * @extends resource<AdSlot>
 */
class AdSlotResource extends Resource
{
    protected static ?string $model = AdSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?string $navigationLabel = 'Advertisement Slots';

    protected static ?int $navigationSort = 65;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('placement')->disabled(),
            TextInput::make('image_url')->label('Banner Image URL')->url()->nullable(),
            TextInput::make('target_url')->label('Destination Click URL')->url()->nullable(),
            TextInput::make('alt_text')->label('Alt Text')->maxLength(180)->nullable(),
            Textarea::make('html_snippet')->label('Sanitized HTML Banner Snippet (optional)')->rows(4)->columnSpanFull(),
            Toggle::make('is_active')->label('Active'),
            Toggle::make('hide_for_paid_plans')->label('Hide for Paid Subscribers')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('placement')->fontFamily('mono'),
                IconColumn::make('is_active')->boolean(),
                IconColumn::make('hide_for_paid_plans')->label('Ad-Free Paid')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdSlots::route('/'),
            'edit' => EditAdSlot::route('/{record}/edit'),
        ];
    }
}
