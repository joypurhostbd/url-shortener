<?php

declare(strict_types=1);

namespace Modules\Identity\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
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
class ManageSocialAuthSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Social Logins';

    protected static ?string $title = 'Social OAuth 2.0 Login Settings';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'social-auth-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'google_enabled' => (bool) $settings->get('identity.google_enabled', config('identity.google.enabled', false)),
            'google_client_id' => (string) $settings->get('identity.google_client_id', config('identity.google.client_id', '')),
            'google_client_secret' => '',
            'facebook_enabled' => (bool) $settings->get('identity.facebook_enabled', config('identity.facebook.enabled', false)),
            'facebook_client_id' => (string) $settings->get('identity.facebook_client_id', config('identity.facebook.client_id', '')),
            'facebook_client_secret' => '',
            'x_enabled' => (bool) $settings->get('identity.x_enabled', config('identity.x.enabled', false)),
            'x_client_id' => (string) $settings->get('identity.x_client_id', config('identity.x.client_id', '')),
            'x_client_secret' => '',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Google OAuth 2.0')
                ->columns(2)
                ->schema([
                    Toggle::make('google_enabled')->label('Enable Google Login')->columnSpanFull(),
                    TextInput::make('google_client_id')->label('Client ID'),
                    TextInput::make('google_client_secret')->label('Client Secret (blank keeps existing)')->password()->revealable(),
                ]),
            Section::make('Facebook OAuth 2.0')
                ->columns(2)
                ->schema([
                    Toggle::make('facebook_enabled')->label('Enable Facebook Login')->columnSpanFull(),
                    TextInput::make('facebook_client_id')->label('App ID'),
                    TextInput::make('facebook_client_secret')->label('App Secret (blank keeps existing)')->password()->revealable(),
                ]),
            Section::make('X (Twitter) OAuth 2.0 + PKCE')
                ->columns(2)
                ->schema([
                    Toggle::make('x_enabled')->label('Enable X Login')->columnSpanFull(),
                    TextInput::make('x_client_id')->label('Client ID'),
                    TextInput::make('x_client_secret')->label('Client Secret (blank keeps existing)')->password()->revealable(),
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
                        Action::make('save')->label('Save Social Settings')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getState();

        foreach (['google', 'facebook', 'x'] as $provider) {
            $settings->set("identity.{$provider}_enabled", (bool) ($state["{$provider}_enabled"] ?? false));
            $settings->set("identity.{$provider}_client_id", trim((string) ($state["{$provider}_client_id"] ?? '')));

            $secret = trim((string) ($state["{$provider}_client_secret"] ?? ''));
            if ($secret !== '') {
                $settings->set("identity.{$provider}_client_secret", $secret, encrypt: true);
            }
        }

        Notification::make()->title('Social login settings saved')->success()->send();
    }
}
