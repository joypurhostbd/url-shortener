<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Filament\Pages;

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
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\Core\Contracts\SettingsRepository;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageAiSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string|UnitEnum|null $navigationGroup = 'Developer & AI';

    protected static ?string $navigationLabel = 'AI Copilot Settings';

    protected static ?string $title = 'AI Copilot Providers, Costs & Rate Limits';

    protected static ?int $navigationSort = 35;

    protected static ?string $slug = 'ai-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'default_provider' => (string) $settings->get('ai.default_provider', config('ai-copilot.default_provider', 'openai')),
            'rate_limit_per_minute' => (int) $settings->get('ai.rate_limit_per_minute', config('ai-copilot.rate_limit_per_minute', 10)),
            'cost_slug_suggestions' => (int) $settings->get('ai.cost_slug_suggestions', config('ai-copilot.costs.slug_suggestions', 1)),
            'cost_bio_generator' => (int) $settings->get('ai.cost_bio_generator', config('ai-copilot.costs.bio_generator', 3)),
            'cost_click_insights' => (int) $settings->get('ai.cost_click_insights', config('ai-copilot.costs.click_insights', 2)),
            'openai_model' => (string) $settings->get('ai.openai_model', config('ai-copilot.openai.model', 'gpt-4o-mini')),
            'openai_api_key' => '',
            'gemini_model' => (string) $settings->get('ai.gemini_model', config('ai-copilot.gemini.model', 'gemini-2.0-flash')),
            'gemini_api_key' => '',
            'claude_model' => (string) $settings->get('ai.claude_model', config('ai-copilot.claude.model', 'claude-3-5-haiku-latest')),
            'claude_api_key' => '',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $providerOptions = [];
        foreach (AiProviderDriver::cases() as $driver) {
            $providerOptions[$driver->value] = $driver->label();
        }

        return $schema->components([
            Section::make('Metering & Rate Limits')
                ->columns(3)
                ->schema([
                    Select::make('default_provider')->label('Default Provider')->options($providerOptions)->required(),
                    TextInput::make('rate_limit_per_minute')->label('Max Requests / Min / User')->numeric()->minValue(1)->required(),
                    TextInput::make('cost_slug_suggestions')->label('Slug Suggestion Cost (Credits)')->numeric()->minValue(1)->required(),
                    TextInput::make('cost_bio_generator')->label('Bio Draft Cost (Credits)')->numeric()->minValue(1)->required(),
                    TextInput::make('cost_click_insights')->label('Click Insights Cost (Credits)')->numeric()->minValue(1)->required(),
                ]),
            Section::make('OpenAI')
                ->columns(2)
                ->schema([
                    TextInput::make('openai_model')->label('Model')->required(),
                    TextInput::make('openai_api_key')->label('API Key (blank keeps existing)')->password()->revealable(),
                ]),
            Section::make('Google Gemini')
                ->columns(2)
                ->schema([
                    TextInput::make('gemini_model')->label('Model')->required(),
                    TextInput::make('gemini_api_key')->label('API Key (blank keeps existing)')->password()->revealable(),
                ]),
            Section::make('Anthropic Claude')
                ->columns(2)
                ->schema([
                    TextInput::make('claude_model')->label('Model')->required(),
                    TextInput::make('claude_api_key')->label('API Key (blank keeps existing)')->password()->revealable(),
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
                        Action::make('save')->label('Save AI Settings')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(SettingsRepository $settings): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getState();

        $settings->set('ai.default_provider', (string) ($state['default_provider'] ?? 'openai'));
        $settings->set('ai.rate_limit_per_minute', max(1, (int) ($state['rate_limit_per_minute'] ?? 10)));
        $settings->set('ai.cost_slug_suggestions', max(1, (int) ($state['cost_slug_suggestions'] ?? 1)));
        $settings->set('ai.cost_bio_generator', max(1, (int) ($state['cost_bio_generator'] ?? 3)));
        $settings->set('ai.cost_click_insights', max(1, (int) ($state['cost_click_insights'] ?? 2)));

        foreach (['openai', 'gemini', 'claude'] as $provider) {
            $settings->set("ai.{$provider}_model", trim((string) ($state["{$provider}_model"] ?? '')));
            $key = trim((string) ($state["{$provider}_api_key"] ?? ''));
            if ($key !== '') {
                $settings->set("ai.{$provider}_api_key", $key, encrypt: true);
            }
        }

        Notification::make()->title('AI Copilot settings saved')->success()->send();
    }
}
