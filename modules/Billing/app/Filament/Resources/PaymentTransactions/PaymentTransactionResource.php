<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\PaymentTransactions;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Billing\Actions\ApproveBankTransferAction;
use Modules\Billing\Actions\RejectBankTransferAction;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Filament\Resources\PaymentTransactions\Pages\ListPaymentTransactions;
use Modules\Billing\Models\PaymentTransaction;
use UnitEnum;

/**
 * @extends resource<PaymentTransaction>
 */
class PaymentTransactionResource extends Resource
{
    protected static ?string $model = PaymentTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & SaaS';

    protected static ?string $navigationLabel = 'Payments & Bank Approvals';

    protected static ?int $navigationSort = 40;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice.invoice_number')->label('Invoice')->fontFamily('mono')->searchable(),
                TextColumn::make('user.email')->label('User')->searchable(),
                TextColumn::make('gateway')
                    ->badge()
                    ->formatStateUsing(static fn (PaymentGatewayDriver $state): string => $state->label()),
                TextColumn::make('amount_minor')
                    ->label('Amount')
                    ->formatStateUsing(static fn (mixed $state, PaymentTransaction $record): string => $record->amountMoney()->format()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (PaymentStatus $state): string => $state->label()),
                TextColumn::make('bank_reference')->label('Bank Ref')->searchable(),
                TextColumn::make('gateway_reference')->label('Gateway Ref')->fontFamily('mono')->toggleable(),
                TextColumn::make('approved_at')->dateTime()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('download_receipt')
                    ->label('Receipt')
                    ->visible(static fn (PaymentTransaction $record): bool => $record->receipt_path !== null && $record->receipt_path !== '')
                    ->url(static fn (PaymentTransaction $record): string => route('billing.receipts.download', ['publicId' => $record->public_id]))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(static fn (PaymentTransaction $record): bool => $record->gateway === PaymentGatewayDriver::BankTransfer && $record->status === PaymentStatus::PendingApproval)
                    ->action(static function (PaymentTransaction $record): void {
                        $admin = auth()->user();
                        if (! $admin instanceof User) {
                            abort(403);
                        }

                        app(ApproveBankTransferAction::class)->execute($admin, $record);

                        Notification::make()
                            ->title('Bank transfer approved')
                            ->body('Invoice marked paid and subscription activated.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(static fn (PaymentTransaction $record): bool => $record->gateway === PaymentGatewayDriver::BankTransfer && $record->status === PaymentStatus::PendingApproval)
                    ->schema([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(static function (PaymentTransaction $record, array $data): void {
                        $admin = auth()->user();
                        if (! $admin instanceof User) {
                            abort(403);
                        }

                        app(RejectBankTransferAction::class)->execute($admin, $record, (string) ($data['reason'] ?? ''));

                        Notification::make()
                            ->title('Bank transfer rejected')
                            ->warning()
                            ->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentTransactions::route('/'),
        ];
    }
}
