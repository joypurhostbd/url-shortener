<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament\Resources\BlacklistRules;

use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Moderation\Enums\BlacklistRuleType;
use Modules\Moderation\Filament\Resources\BlacklistRules\Pages\CreateBlacklistRule;
use Modules\Moderation\Filament\Resources\BlacklistRules\Pages\EditBlacklistRule;
use Modules\Moderation\Filament\Resources\BlacklistRules\Pages\ListBlacklistRules;
use Modules\Moderation\Models\BlacklistRule;
use UnitEnum;

/**
 * @extends resource<BlacklistRule>
 */
class BlacklistRuleResource extends Resource
{
    protected static ?string $model = BlacklistRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string|UnitEnum|null $navigationGroup = 'Moderation';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'pattern';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Blacklist Rule')
                ->columns(2)
                ->schema([
                    Select::make('type')
                        ->options(BlacklistRuleType::options())
                        ->default(BlacklistRuleType::Domain->value)
                        ->required()
                        ->live(),
                    TextInput::make('pattern')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Domain: evil.com · TLD: xyz · Keyword: phishing · Regex: /pattern/i')
                        ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if ($get('type') === BlacklistRuleType::Regex->value && is_string($value)) {
                                if (@preg_match($value, '') === false) {
                                    $fail('The pattern must be a valid PHP regular expression with delimiters (e.g. /malware/i).');
                                }
                            }
                        }),
                    TextInput::make('reason')
                        ->label('Block Reason')
                        ->maxLength(255)
                        ->nullable()
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(static fn (BlacklistRuleType $state): string => $state->label())
                    ->color(static fn (BlacklistRuleType $state): string => $state->color()),
                TextColumn::make('pattern')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('reason')
                    ->limit(50)
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label('Active')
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
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlacklistRules::route('/'),
            'create' => CreateBlacklistRule::route('/create'),
            'edit' => EditBlacklistRule::route('/{record}/edit'),
        ];
    }
}
