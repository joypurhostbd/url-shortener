<?php

declare(strict_types=1);

namespace Modules\Domain\Filament\Resources\Domains;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Filament\Resources\Domains\Pages\CreateDomain;
use Modules\Domain\Filament\Resources\Domains\Pages\EditDomain;
use Modules\Domain\Filament\Resources\Domains\Pages\ListDomains;
use Modules\Domain\Models\Domain;
use UnitEnum;

/**
 * @extends resource<Domain>
 */
class DomainResource extends Resource
{
    protected static ?string $model = Domain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Shortener';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'host';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Domain Details')
                ->columns(2)
                ->schema([
                    TextInput::make('host')
                        ->label('Hostname')
                        ->placeholder('short.example.com')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Enter bare hostname without protocol or trailing slash.'),
                    Select::make('scheme')
                        ->options([
                            'https' => 'HTTPS',
                            'http' => 'HTTP',
                        ])
                        ->default('https')
                        ->required(),
                    Select::make('status')
                        ->options(DomainStatus::options())
                        ->default(DomainStatus::Active->value)
                        ->required(),
                    Toggle::make('is_system')
                        ->label('System Domain Pool')
                        ->default(true)
                        ->helperText('Available for platform users to shorten links on.'),
                    Toggle::make('is_default')
                        ->label('Default Short Domain')
                        ->default(false)
                        ->helperText('Only one domain can be default at a time.'),
                ]),
            Section::make('Optional Domain Redirects')
                ->columns(2)
                ->schema([
                    TextInput::make('root_redirect_url')
                        ->label('Root Redirect URL')
                        ->url()
                        ->maxLength(2048)
                        ->nullable(),
                    TextInput::make('not_found_redirect_url')
                        ->label('404 Redirect URL')
                        ->url()
                        ->maxLength(2048)
                        ->nullable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('host')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->fontFamily('mono'),
                TextColumn::make('scheme')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (DomainStatus $state): string => $state->label())
                    ->color(static fn (DomainStatus $state): string => $state->color()),
                IconColumn::make('is_system')
                    ->label('System')
                    ->boolean(),
                IconColumn::make('is_default')
                    ->label('Default')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('is_default', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDomains::route('/'),
            'create' => CreateDomain::route('/create'),
            'edit' => EditDomain::route('/{record}/edit'),
        ];
    }
}
