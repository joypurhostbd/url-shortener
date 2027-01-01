<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Languages;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Localization\Filament\Resources\Languages\Pages\CreateLanguage;
use Modules\Localization\Filament\Resources\Languages\Pages\EditLanguage;
use Modules\Localization\Filament\Resources\Languages\Pages\ListLanguages;
use Modules\Localization\Models\Language;
use UnitEnum;

/**
 * @extends resource<Language>
 */
class LanguageResource extends Resource
{
    protected static ?string $model = Language::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Locale Code (e.g. en, bn, ar)')->required()->maxLength(12)->unique(ignoreRecord: true),
            TextInput::make('name')->label('English Name')->required()->maxLength(80),
            TextInput::make('native_name')->label('Native Name (e.g. বাংলা)')->required()->maxLength(80),
            Select::make('direction')->options(['ltr' => 'LTR (Left to Right)', 'rtl' => 'RTL (Right to Left)'])->default('ltr')->required(),
            Toggle::make('is_default')->label('Default Language'),
            Toggle::make('is_active')->label('Active in Language Menu')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('native_name')->searchable(),
                TextColumn::make('direction')->badge(),
                IconColumn::make('is_default')->label('Default')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(static fn (Language $record): bool => ! $record->is_default),
            ])
            ->defaultSort('is_default', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLanguages::route('/'),
            'create' => CreateLanguage::route('/create'),
            'edit' => EditLanguage::route('/{record}/edit'),
        ];
    }
}
