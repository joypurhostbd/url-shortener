<?php

declare(strict_types=1);

namespace Modules\BioPage\Filament\Resources\BioPages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\BioPage\Filament\Resources\BioPages\Pages\ListBioPages;
use Modules\BioPage\Models\BioPage;
use UnitEnum;

/**
 * @extends resource<BioPage>
 */
class BioPageResource extends Resource
{
    protected static ?string $model = BioPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Shortener';

    protected static ?int $navigationSort = 28;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->label('Handle')
                    ->prefix('@')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('title')->searchable()->sortable(),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('views_count')->label('Views')->numeric()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('toggle_publish')
                    ->label(static fn (BioPage $record): string => $record->is_published ? 'Unpublish' : 'Publish')
                    ->action(static fn (BioPage $record): bool => $record->update(['is_published' => ! $record->is_published])),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBioPages::route('/'),
        ];
    }
}
