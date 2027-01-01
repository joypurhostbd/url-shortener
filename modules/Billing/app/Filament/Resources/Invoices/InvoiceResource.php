<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\Invoices;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Filament\Resources\Invoices\Pages\ListInvoices;
use Modules\Billing\Models\Invoice;
use UnitEnum;

/**
 * @extends resource<Invoice>
 */
class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & SaaS';

    protected static ?int $navigationSort = 30;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('plan.name')->label('Plan'),
                TextColumn::make('gateway')
                    ->badge()
                    ->formatStateUsing(static fn (PaymentGatewayDriver $state): string => $state->label()),
                TextColumn::make('total_minor')
                    ->label('Total')
                    ->formatStateUsing(static fn (mixed $state, Invoice $record): string => $record->totalMoney()->format()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (InvoiceStatus $state): string => $state->label()),
                TextColumn::make('paid_at')->dateTime()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('view_invoice')
                    ->label('View')
                    ->url(static fn (Invoice $record): string => route('billing.invoices.show', ['publicId' => $record->public_id]))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
        ];
    }
}
