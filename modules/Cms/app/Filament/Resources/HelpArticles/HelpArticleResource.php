<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\HelpArticles;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Cms\Filament\Resources\HelpArticles\Pages\CreateHelpArticle;
use Modules\Cms\Filament\Resources\HelpArticles\Pages\EditHelpArticle;
use Modules\Cms\Filament\Resources\HelpArticles\Pages\ListHelpArticles;
use Modules\Cms\Models\HelpArticle;
use Modules\Cms\Models\HelpCategory;
use UnitEnum;

/**
 * @extends resource<HelpArticle>
 */
class HelpArticleResource extends Resource
{
    protected static ?string $model = HelpArticle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?int $navigationSort = 35;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('category_id')
                ->label('Category')
                ->options(static fn (): array => HelpCategory::query()->pluck('name', 'id')->all())
                ->required(),
            TextInput::make('slug')->required()->maxLength(160)->unique(ignoreRecord: true),
            TextInput::make('question')->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('answer_markdown')->label('Answer (Markdown)')->rows(8)->required()->columnSpanFull(),
            Toggle::make('is_featured')->default(false),
            Toggle::make('is_published')->default(true),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')->searchable()->sortable()->limit(55),
                TextColumn::make('category.name')->label('Category'),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('helpful_yes')->label('Helpful')->numeric(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHelpArticles::route('/'),
            'create' => CreateHelpArticle::route('/create'),
            'edit' => EditHelpArticle::route('/{record}/edit'),
        ];
    }
}
