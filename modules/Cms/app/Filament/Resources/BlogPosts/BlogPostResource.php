<?php

declare(strict_types=1);

namespace Modules\Cms\Filament\Resources\BlogPosts;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Cms\Enums\ContentStatus;
use Modules\Cms\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use Modules\Cms\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use Modules\Cms\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use Modules\Cms\Models\BlogCategory;
use Modules\Cms\Models\BlogPost;
use UnitEnum;

/**
 * @extends resource<BlogPost>
 */
class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200),
            TextInput::make('slug')->required()->maxLength(160)->unique(ignoreRecord: true),
            Select::make('category_id')
                ->label('Category')
                ->options(static fn (): array => BlogCategory::query()->pluck('name', 'id')->all())
                ->nullable(),
            Select::make('status')
                ->options(['draft' => 'Draft', 'published' => 'Published'])
                ->default('draft')
                ->required(),
            DateTimePicker::make('published_at'),
            TextInput::make('featured_image_url')->url()->nullable(),
            Textarea::make('excerpt')->rows(2)->columnSpanFull(),
            Textarea::make('content_markdown')->label('Markdown Content')->rows(10)->required()->columnSpanFull(),
            TextInput::make('meta_title')->maxLength(200),
            TextInput::make('meta_description')->maxLength(320),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (ContentStatus $state): string => $state->label()),
                TextColumn::make('views_count')->label('Views')->numeric()->sortable(),
                TextColumn::make('published_at')->dateTime()->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogPosts::route('/'),
            'create' => CreateBlogPost::route('/create'),
            'edit' => EditBlogPost::route('/{record}/edit'),
        ];
    }
}
