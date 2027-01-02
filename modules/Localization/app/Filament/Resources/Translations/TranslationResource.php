<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Translations;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Localization\Filament\Resources\Translations\Pages\CreateTranslation;
use Modules\Localization\Filament\Resources\Translations\Pages\EditTranslation;
use Modules\Localization\Filament\Resources\Translations\Pages\ListTranslations;
use Modules\Localization\Models\Language;
use Modules\Localization\Models\Translation;
use UnitEnum;

/**
 * @extends resource<Translation>
 */
class TranslationResource extends Resource
{
    protected static ?string $model = Translation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?int $navigationSort = 55;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('language_code')
                ->label('Language')
                ->options(static fn (): array => Language::query()->pluck('name', 'code')->all())
                ->required(),
            TextInput::make('group')->default('ui')->required()->maxLength(64),
            TextInput::make('key')->required()->maxLength(191),
            Textarea::make('value')->required()->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('language_code')->label('Locale')->badge()->searchable()->sortable(),
                TextColumn::make('group')->fontFamily('mono'),
                TextColumn::make('key')
                    ->fontFamily('mono')
                    ->limit(40)
                    ->tooltip(static fn (Translation $record): string => $record->key)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('value')
                    ->limit(45)
                    ->tooltip(static fn (Translation $record): string => $record->value)
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTranslations::route('/'),
            'create' => CreateTranslation::route('/create'),
            'edit' => EditTranslation::route('/{record}/edit'),
        ];
    }
}
