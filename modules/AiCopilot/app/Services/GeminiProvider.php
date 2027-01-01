<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Services;

use Illuminate\Support\Facades\Http;
use Modules\AiCopilot\Contracts\AiTextProvider;
use Modules\AiCopilot\Data\AiCompletionData;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\Core\Contracts\SettingsRepository;
use RuntimeException;

final class GeminiProvider implements AiTextProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): AiProviderDriver
    {
        return AiProviderDriver::Gemini;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function complete(string $systemPrompt, string $userPrompt): AiCompletionData
    {
        $model = $this->model();
        $started = microtime(true);
        $baseUrl = rtrim((string) config('ai-copilot.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey(),
        ])
            ->timeout(20)
            ->post("{$baseUrl}/models/{$model}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini request failed (HTTP '.$response->status().').');
        }

        $content = trim((string) $response->json('candidates.0.content.parts.0.text', ''));
        if ($content === '') {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return new AiCompletionData(
            provider: AiProviderDriver::Gemini,
            model: $model,
            content: $content,
            durationMs: (int) round((microtime(true) - $started) * 1000),
        );
    }

    private function apiKey(): string
    {
        return trim((string) $this->settings->get('ai.gemini_api_key', config('ai-copilot.gemini.api_key', '')));
    }

    private function model(): string
    {
        return trim((string) $this->settings->get('ai.gemini_model', config('ai-copilot.gemini.model', 'gemini-2.0-flash')));
    }
}
