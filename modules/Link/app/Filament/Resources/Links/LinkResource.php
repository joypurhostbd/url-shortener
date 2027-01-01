<?php

declare(strict_types=1);

namespace Modules\Link\Filament\Resources\Links;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Filament\Resources\Links\Pages\ListLinks;
use Modules\Link\Filament\Resources\Links\Pages\ViewLink;
use Modules\Link\Models\Link;
use UnitEnum;

/**
 * @extends resource<Link>
 */
class LinkResource extends Resource
{
    protected static ?string $model = Link::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Shortener';

    protected static ?int $navigationSort = 10;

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
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('original_url')
                    ->label('Destination URL')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (LinkStatus $state): string => $state->label())
                    ->color(static fn (LinkStatus $state): string => $state->color()),
                TextColumn::make('clicks_count')
                    ->label('Clicks')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('user_id')
                    ->label('Owner')
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? "User #{$state}" : 'Anonymous')
                    ->badge()
                    ->color(static fn (mixed $state): string => $state !== null ? 'info' : 'gray'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(LinkStatus::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('toggle_status')
                    ->label(static fn (Link $record): string => $record->status === LinkStatus::Active ? 'Disable' : 'Enable')
                    ->color(static fn (Link $record): string => $record->status === LinkStatus::Active ? 'warning' : 'success')
                    ->action(static function (Link $record): void {
                        $record->update([
                            'status' => $record->status === LinkStatus::Active
                                ? LinkStatus::Disabled
                                : LinkStatus::Active,
                        ]);
                    }),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Link Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('public_id')->label('Public ID')->fontFamily('mono')->copyable(),
                    TextEntry::make('slug')->fontFamily('mono'),
                    TextEntry::make('original_url')->label('Destination URL')->columnSpanFull(),
                    TextEntry::make('title')->placeholder('—'),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(static fn (LinkStatus $state): string => $state->label())
                        ->color(static fn (LinkStatus $state): string => $state->color()),
                    TextEntry::make('clicks_count')->label('Total Clicks'),
                    TextEntry::make('max_clicks')->label('Max Clicks')->placeholder('Unlimited'),
                    TextEntry::make('expires_at')->dateTime()->placeholder('Never'),
                    TextEntry::make('last_clicked_at')->dateTime()->placeholder('Never'),
                    TextEntry::make('created_at')->dateTime(),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLinks::route('/'),
            'view' => ViewLink::route('/{record}'),
        ];
    }
}
