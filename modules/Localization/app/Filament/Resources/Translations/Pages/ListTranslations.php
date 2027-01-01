<?php

declare(strict_types=1);

namespace Modules\Localization\Filament\Resources\Translations\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Localization\Contracts\TranslationManager;
use Modules\Localization\Filament\Resources\Translations\TranslationResource;
use Modules\Localization\Models\Language;

class ListTranslations extends ListRecords
{
    protected static string $resource = TranslationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import_json')
                ->label('Import JSON')
                ->schema([
                    Select::make('language_code')
                        ->label('Target Language')
                        ->options(static fn (): array => Language::query()->pluck('name', 'code')->all())
                        ->required(),
                    Textarea::make('json')
                        ->label('Key-Value JSON Object')
                        ->placeholder('{"hero_title": "Shorten links fast"}')
                        ->rows(8)
                        ->required(),
                ])
                ->action(static function (array $data): void {
                    $decoded = json_decode((string) ($data['json'] ?? ''), true);
                    if (! is_array($decoded)) {
                        Notification::make()->title('Invalid JSON payload')->danger()->send();

                        return;
                    }

                    $clean = [];
                    foreach ($decoded as $k => $v) {
                        if (is_string($k) && is_string($v)) {
                            $clean[$k] = $v;
                        }
                    }

                    $imported = app(TranslationManager::class)->importJson((string) $data['language_code'], $clean);
                    Notification::make()->title("Imported {$imported} translation strings")->success()->send();
                }),
        ];
    }
}
