<?php

declare(strict_types=1);

namespace Modules\Moderation\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Moderation\Enums\CaptchaDriver;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageModerationSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static string|UnitEnum|null $navigationGroup = 'Moderation';

    protected static ?string $navigationLabel = 'Captcha & Protection';

    protected static ?string $title = 'Captcha & Anonymous Protection';

    protected static ?int $navigationSort = 35;

    protected static ?string $slug = 'moderation-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'captcha_driver' => (string) $settings->get('moderation.captcha_driver', CaptchaDriver::None->value),
            'captcha_site_key' => (string) $settings->get('moderation.captcha_site_key', ''),
            'captcha_secret_key' => '',
            'recaptcha_min_score' => (float) $settings->get(
                'moderation.recaptcha_min_score',
                config('moderation.captcha.default_min_score', 0.5),
            ),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Anonymous Captcha Protection')
                ->description('Shown exclusively to unauthenticated visitors shortening URLs.')
                ->columns(2)
                ->schema([
                    Select::make('captcha_driver')
                        ->label('Captcha Provider')
                        ->options(CaptchaDriver::options())
                        ->required(),
                    TextInput::make('recaptcha_min_score')
                        ->label('reCAPTCHA v3 Minimum Score')
                        ->numeric()
                        ->minValue(0.1)
                        ->maxValue(1.0)
                        ->step(0.1)
                        ->default(0.5),
                    TextInput::make('captcha_site_key')
                        ->label('Site Key (Public)')
                        ->maxLength(255)
                        ->nullable(),
                    TextInput::make('captcha_secret_key')
                        ->label('Secret Key (Encrypted at Rest)')
                        ->password()
                        ->revealable()
                        ->maxLength(255)
                        ->placeholder('Leave blank to keep existing secret')
                        ->nullable(),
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
                            ->label('Save Moderation Settings')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getState();

        $driver = CaptchaDriver::tryFrom((string) ($state['captcha_driver'] ?? '')) ?? CaptchaDriver::None;
        $settings->set('moderation.captcha_driver', $driver->value);
        $settings->set('moderation.captcha_site_key', trim((string) ($state['captcha_site_key'] ?? '')));
        $settings->set('moderation.recaptcha_min_score', (float) ($state['recaptcha_min_score'] ?? 0.5));

        $secret = trim((string) ($state['captcha_secret_key'] ?? ''));

        if ($secret !== '') {
            $settings->set('moderation.captcha_secret_key', $secret, encrypt: true);
        }

        Notification::make()
            ->title('Moderation settings saved')
            ->success()
            ->send();
    }
}
