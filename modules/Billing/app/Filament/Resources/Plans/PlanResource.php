<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\Plans;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Filament\Resources\Plans\Pages\CreatePlan;
use Modules\Billing\Filament\Resources\Plans\Pages\EditPlan;
use Modules\Billing\Filament\Resources\Plans\Pages\ListPlans;
use Modules\Billing\Models\Plan;
use UnitEnum;

/**
 * @extends resource<Plan>
 */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & SaaS';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $quotaInputs = array_map(
            static fn (PlanQuota $quota): TextInput => TextInput::make('limits.'.$quota->value)
                ->label($quota->label())
                ->numeric()
                ->nullable()
                ->helperText('Leave blank for unlimited; 0 disables creation.'),
            PlanQuota::cases(),
        );

        $featureToggles = array_map(
            static fn (PlanFeature $feature): Toggle => Toggle::make('features.'.$feature->value)
                ->label($feature->label()),
            PlanFeature::cases(),
        );

        return $schema->components([
            Section::make('Plan Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('slug')->required()->maxLength(100)->unique(ignoreRecord: true),
                    Textarea::make('description')->columnSpanFull(),
                    TextInput::make('currency')->required()->maxLength(3)->default('BDT'),
                    TextInput::make('sort_order')->numeric()->default(0),
                    TextInput::make('price_monthly_minor')->label('Monthly Price (Minor Units, e.g. 99900 = 999.00)')->numeric()->required()->default(0),
                    TextInput::make('price_yearly_minor')->label('Yearly Price (Minor Units)')->numeric()->required()->default(0),
                    TextInput::make('price_monthly_usd_minor')->label('Monthly USD Price (Cents, optional for PayPal)')->numeric()->nullable(),
                    TextInput::make('price_yearly_usd_minor')->label('Yearly USD Price (Cents, optional for PayPal)')->numeric()->nullable(),
                    TextInput::make('trial_days')->numeric()->default(0),
                    Toggle::make('is_default')->label('Default Free Plan'),
                    Toggle::make('is_featured')->label('Featured / Popular'),
                    Toggle::make('is_active')->label('Active')->default(true),
                ]),
            Section::make('Resource Quotas')
                ->columns(3)
                ->schema($quotaInputs),
            Section::make('Feature Entitlements')
                ->columns(3)
                ->schema($featureToggles),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->fontFamily('mono'),
                TextColumn::make('price_monthly_minor')
                    ->label('Monthly')
                    ->formatStateUsing(static fn (mixed $state, Plan $record): string => $record->priceFor(BillingCycle::Monthly)->format()),
                TextColumn::make('price_yearly_minor')
                    ->label('Yearly')
                    ->formatStateUsing(static fn (mixed $state, Plan $record): string => $record->priceFor(BillingCycle::Yearly)->format()),
                IconColumn::make('is_default')->label('Default')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('sort_order', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }
}
