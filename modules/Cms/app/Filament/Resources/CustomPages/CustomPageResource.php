<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\CustomPages;

use BackedEnum;
use Filament\Actions\DeleteAction;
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
use Modules\Cms\Filament\Resources\CustomPages\Pages\CreateCustomPage;
use Modules\Cms\Filament\Resources\CustomPages\Pages\EditCustomPage;
use Modules\Cms\Filament\Resources\CustomPages\Pages\ListCustomPages;
use Modules\Cms\Models\CustomPage;
use UnitEnum;

/**
 * @extends resource<CustomPage>
 */
class CustomPageResource extends Resource
{
    protected static ?string $model = CustomPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200),
            TextInput::make('slug')->required()->maxLength(140)->unique(ignoreRecord: true),
            Textarea::make('content_markdown')->label('Markdown Content')->rows(10)->required()->columnSpanFull(),
            TextInput::make('meta_title')->maxLength(200),
            TextInput::make('meta_description')->maxLength(320),
            Toggle::make('show_in_footer')->default(true),
            Toggle::make('is_published')->default(true),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->fontFamily('mono'),
                IconColumn::make('show_in_footer')->label('Footer')->boolean(),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomPages::route('/'),
            'create' => CreateCustomPage::route('/create'),
            'edit' => EditCustomPage::route('/{record}/edit'),
        ];
    }
}
