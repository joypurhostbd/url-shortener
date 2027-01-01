<?php

declare(strict_types=1);

namespace Modules\Integration\Filament\Resources\WebhookEndpoints;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Integration\Filament\Resources\WebhookEndpoints\Pages\ListWebhookEndpoints;
use Modules\Integration\Models\WebhookEndpoint;
use UnitEnum;

/**
 * @extends resource<WebhookEndpoint>
 */
class WebhookEndpointResource extends Resource
{
    protected static ?string $model = WebhookEndpoint::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Developer & AI';

    protected static ?string $navigationLabel = 'Webhooks & Zapier';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Owner')->searchable(),
                TextColumn::make('source')->badge(),
                TextColumn::make('url')->limit(40),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('failure_count')->numeric()->sortable(),
                TextColumn::make('last_triggered_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhookEndpoints::route('/'),
        ];
    }
}
