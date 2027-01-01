<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Services;

use Illuminate\Support\Facades\Http;
use Modules\AiCopilot\Contracts\AiTextProvider;
use Modules\AiCopilot\Data\AiCompletionData;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\Core\Contracts\SettingsRepository;
use RuntimeException;

final class OpenAiProvider implements AiTextProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): AiProviderDriver
    {
        return AiProviderDriver::OpenAi;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function complete(string $systemPrompt, string $userPrompt): AiCompletionData
    {
        $model = $this->model();
        $started = microtime(true);

        $response = Http::withToken($this->apiKey())
            ->timeout(20)
            ->post(rtrim((string) config('ai-copilot.openai.base_url', 'https://api.openai.com/v1'), '/').'/chat/completions', [
                'model' => $model,
                'temperature' => 0.4,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI request failed (HTTP '.$response->status().').');
        }

        $content = trim((string) $response->json('choices.0.message.content', ''));
        if ($content === '') {
            throw new RuntimeException('OpenAI returned an empty response.');
        }

        return new AiCompletionData(
            provider: AiProviderDriver::OpenAi,
            model: $model,
            content: $content,
            durationMs: (int) round((microtime(true) - $started) * 1000),
        );
    }

    private function apiKey(): string
    {
        return trim((string) $this->settings->get('ai.openai_api_key', config('ai-copilot.openai.api_key', '')));
    }

    private function model(): string
    {
        return trim((string) $this->settings->get('ai.openai_model', config('ai-copilot.openai.model', 'gpt-4o-mini')));
    }
}
