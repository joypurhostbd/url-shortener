<?php

declare(strict_types=1);

return [
    'name' => 'AiCopilot',

    'default_provider' => env('AI_DEFAULT_PROVIDER', 'openai'),
    'rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 10),
    'default_monthly_credits' => (int) env('AI_DEFAULT_MONTHLY_CREDITS', 25),
    'admin_monthly_credits' => (int) env('AI_ADMIN_MONTHLY_CREDITS', 100000),

    'costs' => [
        'slug_suggestions' => (int) env('AI_COST_SLUG', 1),
        'bio_generator' => (int) env('AI_COST_BIO', 3),
        'click_insights' => (int) env('AI_COST_INSIGHTS', 2),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY', ''),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    ],

    'claude' => [
        'api_key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-3-5-haiku-latest'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
    ],
];
