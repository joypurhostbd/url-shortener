<?php

declare(strict_types=1);

namespace Modules\Integration\Filament\Pages;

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
class ManageIntegrationSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Developer & AI';

    protected static ?string $navigationLabel = 'Integration Settings';

    protected static ?string $title = 'Slack & Integration Settings';

    protected static ?int $navigationSort = 25;

    protected static ?string $slug = 'integration-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'slack_enabled' => (bool) $settings->get('integration.slack_enabled', config('integration.slack.enabled', false)),
            'slack_signing_secret' => '',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Slack Slash Command Configuration')
                ->schema([
                    Toggle::make('slack_enabled')->label('Enable Slack /shorten Slash Command'),
                    TextInput::make('slack_signing_secret')
                        ->label('Slack Signing Secret (leave blank to keep existing)')
                        ->password()
                        ->revealable(),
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
                        Action::make('save')->label('Save Settings')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getState();

        $settings->set('integration.slack_enabled', (bool) ($state['slack_enabled'] ?? false));
        $secret = trim((string) ($state['slack_signing_secret'] ?? ''));
        if ($secret !== '') {
            $settings->set('integration.slack_signing_secret', $secret, encrypt: true);
        }

        Notification::make()->title('Integration settings saved')->success()->send();
    }
}
