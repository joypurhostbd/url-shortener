<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Services;

use Illuminate\Support\Facades\Http;
use Modules\AiCopilot\Contracts\AiTextProvider;
use Modules\AiCopilot\Data\AiCompletionData;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\Core\Contracts\SettingsRepository;
use RuntimeException;

final class ClaudeProvider implements AiTextProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): AiProviderDriver
    {
        return AiProviderDriver::Claude;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function complete(string $systemPrompt, string $userPrompt): AiCompletionData
    {
        $model = $this->model();
        $started = microtime(true);

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey(),
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout(20)
            ->post(rtrim((string) config('ai-copilot.claude.base_url', 'https://api.anthropic.com/v1'), '/').'/messages', [
                'model' => $model,
                'max_tokens' => 800,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Claude request failed (HTTP '.$response->status().').');
        }

        $content = trim((string) $response->json('content.0.text', ''));
        if ($content === '') {
            throw new RuntimeException('Claude returned an empty response.');
        }

        return new AiCompletionData(
            provider: AiProviderDriver::Claude,
            model: $model,
            content: $content,
            durationMs: (int) round((microtime(true) - $started) * 1000),
        );
    }

    private function apiKey(): string
    {
        return trim((string) $this->settings->get('ai.claude_api_key', config('ai-copilot.claude.api_key', '')));
    }

    private function model(): string
    {
        return trim((string) $this->settings->get('ai.claude_model', config('ai-copilot.claude.model', 'claude-3-5-haiku-latest')));
    }
}
