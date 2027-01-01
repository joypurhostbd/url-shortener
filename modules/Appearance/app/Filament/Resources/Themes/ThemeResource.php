<?php

declare(strict_types=1);

namespace Modules\Appearance\Filament\Resources\Themes;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Appearance\Enums\ColorScheme;
use Modules\Appearance\Filament\Resources\Themes\Pages\CreateTheme;
use Modules\Appearance\Filament\Resources\Themes\Pages\EditTheme;
use Modules\Appearance\Filament\Resources\Themes\Pages\ListThemes;
use Modules\Appearance\Models\Theme;
use UnitEnum;

/**
 * @extends resource<Theme>
 */
class ThemeResource extends Resource
{
    protected static ?string $model = Theme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Appearance';

    protected static ?string $navigationLabel = 'Themes & Template Editor';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Theme Identity & Child Inheritance')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('slug')->required()->maxLength(80)->unique(ignoreRecord: true),
                    Select::make('parent_slug')
                        ->label('Parent Theme (for Child Themes)')
                        ->options(static fn (): array => Theme::query()->pluck('name', 'slug')->all())
                        ->nullable(),
                    Select::make('color_scheme')
                        ->label('Default Color Scheme')
                        ->options(ColorScheme::options())
                        ->default('default')
                        ->required(),
                    Toggle::make('is_active')->label('Active Site Theme'),
                ]),
            Section::make('Design Tokens (ADR-0005 Safe Variables)')
                ->columns(3)
                ->schema([
                    ColorPicker::make('tokens.brand_primary')->label('Primary Brand Color'),
                    ColorPicker::make('tokens.brand_secondary')->label('Secondary Brand Color'),
                    ColorPicker::make('tokens.accent_color')->label('Accent Color'),
                    TextInput::make('tokens.radius_card')->label('Card Border Radius (e.g. 16px)'),
                    TextInput::make('tokens.font_family')->label('Heading Font Stack'),
                ]),
            Section::make('Safe Template Editor (Sanitized CSS & Header/Footer Snippets)')
                ->description('All PHP, Blade directives, <script>, and unsafe CSS (@import, expression) are automatically stripped.')
                ->schema([
                    Textarea::make('custom_css')->label('Custom CSS')->rows(5),
                    Textarea::make('header_html')->label('Header Announcement Snippet (Safe HTML only)')->rows(3),
                    Textarea::make('footer_html')->label('Footer Custom Snippet (Safe HTML only)')->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->fontFamily('mono'),
                TextColumn::make('parent_slug')->label('Parent')->placeholder('Base'),
                TextColumn::make('color_scheme')
                    ->badge()
                    ->formatStateUsing(static fn (ColorScheme $state): string => $state->label()),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Activate')
                    ->color('success')
                    ->visible(static fn (Theme $record): bool => ! $record->is_active)
                    ->action(static function (Theme $record): void {
                        $record->update(['is_active' => true]);
                        Notification::make()->title("Theme '{$record->name}' activated")->success()->send();
                    }),
                Action::make('clone_child')
                    ->label('Create Child Theme')
                    ->action(static function (Theme $record): void {
                        $slug = $record->slug.'-child-'.substr((string) time(), -4);
                        Theme::query()->create([
                            'slug' => $slug,
                            'name' => $record->name.' (Child)',
                            'parent_slug' => $record->slug,
                            'color_scheme' => $record->color_scheme,
                            'is_active' => false,
                            'is_system' => false,
                            'tokens' => $record->tokens ?? [],
                        ]);
                        Notification::make()->title('Child theme created')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->visible(static fn (Theme $record): bool => ! $record->is_system && ! $record->is_active),
            ])
            ->defaultSort('is_active', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThemes::route('/'),
            'create' => CreateTheme::route('/create'),
            'edit' => EditTheme::route('/{record}/edit'),
        ];
    }
}
