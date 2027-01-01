<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\Subscriptions;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use Modules\Billing\Models\Subscription;
use UnitEnum;

/**
 * @extends resource<Subscription>
 */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & SaaS';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('plan.name')->label('Plan')->sortable(),
                TextColumn::make('billing_cycle')
                    ->label('Cycle')
                    ->badge()
                    ->formatStateUsing(static fn (BillingCycle $state): string => $state->label()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (SubscriptionStatus $state): string => $state->label()),
                TextColumn::make('gateway')->label('Gateway'),
                TextColumn::make('starts_at')->dateTime()->sortable(),
                TextColumn::make('ends_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
        ];
    }
}
