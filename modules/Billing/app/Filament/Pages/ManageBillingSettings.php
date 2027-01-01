<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Contracts\SettingsRepository;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageBillingSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Billing & SaaS';

    protected static ?string $navigationLabel = 'Payment Gateways';

    protected static ?string $title = 'Billing & Payment Gateway Settings';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'billing-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'tax_bps' => (int) $settings->get('billing.tax_bps', config('billing.tax_bps', 0)),
            'paypal_enabled' => (bool) $settings->get('billing.paypal_enabled', config('billing.paypal.enabled', false)),
            'paypal_sandbox' => (bool) $settings->get('billing.paypal_sandbox', config('billing.paypal.sandbox', true)),
            'paypal_client_id' => (string) $settings->get('billing.paypal_client_id', config('billing.paypal.client_id', '')),
            'paypal_client_secret' => '',
            'paypal_webhook_id' => (string) $settings->get('billing.paypal_webhook_id', config('billing.paypal.webhook_id', '')),
            'bkash_enabled' => (bool) $settings->get('billing.bkash_enabled', config('billing.bkash.enabled', false)),
            'bkash_sandbox' => (bool) $settings->get('billing.bkash_sandbox', config('billing.bkash.sandbox', true)),
            'bkash_app_key' => (string) $settings->get('billing.bkash_app_key', config('billing.bkash.app_key', '')),
            'bkash_app_secret' => '',
            'bkash_username' => (string) $settings->get('billing.bkash_username', config('billing.bkash.username', '')),
            'bkash_password' => '',
            'bkash_webhook_secret' => '',
            'bank_transfer_enabled' => (bool) $settings->get('billing.bank_transfer_enabled', config('billing.bank_transfer.enabled', true)),
            'bank_transfer_instructions' => (string) $settings->get('billing.bank_transfer_instructions', config('billing.bank_transfer.instructions', '')),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tax & General Billing')
                ->columns(2)
                ->schema([
                    TextInput::make('tax_bps')
                        ->label('VAT / Tax Rate (Basis Points: 1500 = 15.00%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(5000)
                        ->default(0),
                ]),
            Section::make('PayPal REST v2')
                ->columns(2)
                ->schema([
                    Toggle::make('paypal_enabled')->label('Enable PayPal'),
                    Toggle::make('paypal_sandbox')->label('Sandbox Mode'),
                    TextInput::make('paypal_client_id')->label('Client ID'),
                    TextInput::make('paypal_client_secret')->label('Client Secret (leave blank to keep existing)')->password()->revealable(),
                    TextInput::make('paypal_webhook_id')->label('Webhook ID')->columnSpanFull(),
                ]),
            Section::make('bKash Tokenized Checkout')
                ->columns(2)
                ->schema([
                    Toggle::make('bkash_enabled')->label('Enable bKash'),
                    Toggle::make('bkash_sandbox')->label('Sandbox Mode'),
                    TextInput::make('bkash_app_key')->label('App Key'),
                    TextInput::make('bkash_app_secret')->label('App Secret (leave blank to keep existing)')->password()->revealable(),
                    TextInput::make('bkash_username')->label('Merchant Username'),
                    TextInput::make('bkash_password')->label('Merchant Password (leave blank to keep existing)')->password()->revealable(),
                    TextInput::make('bkash_webhook_secret')->label('Webhook HMAC Secret (leave blank to keep existing)')->password()->revealable()->columnSpanFull(),
                ]),
            Section::make('Manual Bank Transfer')
                ->schema([
                    Toggle::make('bank_transfer_enabled')->label('Enable Bank Transfer (Manual Admin Approval)'),
                    Textarea::make('bank_transfer_instructions')
                        ->label('Bank & MFS Payment Instructions')
                        ->rows(5),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save Gateway Settings')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getState();

        $settings->set('billing.tax_bps', max(0, (int) ($state['tax_bps'] ?? 0)));
        $settings->set('billing.paypal_enabled', (bool) ($state['paypal_enabled'] ?? false));
        $settings->set('billing.paypal_sandbox', (bool) ($state['paypal_sandbox'] ?? true));
        $settings->set('billing.paypal_client_id', trim((string) ($state['paypal_client_id'] ?? '')));
        $settings->set('billing.paypal_webhook_id', trim((string) ($state['paypal_webhook_id'] ?? '')));

        if (trim((string) ($state['paypal_client_secret'] ?? '')) !== '') {
            $settings->set('billing.paypal_client_secret', trim((string) $state['paypal_client_secret']), encrypt: true);
        }

        $settings->set('billing.bkash_enabled', (bool) ($state['bkash_enabled'] ?? false));
        $settings->set('billing.bkash_sandbox', (bool) ($state['bkash_sandbox'] ?? true));
        $settings->set('billing.bkash_app_key', trim((string) ($state['bkash_app_key'] ?? '')));
        $settings->set('billing.bkash_username', trim((string) ($state['bkash_username'] ?? '')));

        foreach (['bkash_app_secret', 'bkash_password', 'bkash_webhook_secret'] as $secretField) {
            $val = trim((string) ($state[$secretField] ?? ''));
            if ($val !== '') {
                $settings->set('billing.'.$secretField, $val, encrypt: true);
            }
        }

        $settings->set('billing.bank_transfer_enabled', (bool) ($state['bank_transfer_enabled'] ?? true));
        $settings->set('billing.bank_transfer_instructions', (string) ($state['bank_transfer_instructions'] ?? ''));

        Notification::make()
            ->title('Billing settings saved')
            ->success()
            ->send();
    }
}
