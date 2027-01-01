<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Pages;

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
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Settings & Features';

    protected static ?string $title = 'Platform Settings & Feature Flags';

    protected static ?int $navigationSort = 100;

    protected static ?string $slug = 'settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(SettingsRepository $settings, FeatureManager $features): void
    {
        $this->form->fill([
            'general' => [
                'site_name' => (string) $settings->get('general.site_name', config('app.name')),
                'support_email' => (string) $settings->get('general.support_email', config('mail.from.address')),
            ],
            'features' => $features->all(),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $featureToggles = array_map(
            static fn (Feature $feature): Toggle => Toggle::make('features.'.$feature->value)
                ->label($feature->label())
                ->helperText($feature->description()),
            Feature::cases(),
        );

        return $schema->components([
            Section::make('General Configuration')
                ->description('Core platform identity and support contact details.')
                ->columns(2)
                ->schema([
                    TextInput::make('general.site_name')
                        ->label('Site Name')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('general.support_email')
                        ->label('Support Email')
                        ->email()
                        ->required()
                        ->maxLength(255),
                ]),
            Section::make('Feature Flags')
                ->description('Enable or disable platform capabilities globally without redeploying.')
                ->columns(2)
                ->schema($featureToggles),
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
                            ->label('Save Settings')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings, FeatureManager $features): void
    {
        /** @var array{general?: array<string, mixed>, features?: array<string, mixed>} $state */
        $state = $this->form->getState();

        $general = $state['general'] ?? [];

        if (isset($general['site_name'])) {
            $settings->set('general.site_name', (string) $general['site_name']);
        }

        if (isset($general['support_email'])) {
            $settings->set('general.support_email', (string) $general['support_email']);
        }

        $featureStates = $state['features'] ?? [];

        foreach (Feature::cases() as $feature) {
            if ((bool) ($featureStates[$feature->value] ?? false)) {
                $features->enable($feature);
            } else {
                $features->disable($feature);
            }
        }

        Notification::make()
            ->title('Settings saved')
            ->body('Platform configuration and feature flags have been updated.')
            ->success()
            ->send();
    }
}
