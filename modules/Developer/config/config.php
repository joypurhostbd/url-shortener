<?php

declare(strict_types=1);

return [
    'name' => 'Developer',
    'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),
    'max_tokens_per_user' => (int) env('API_MAX_TOKENS_PER_USER', 20),
];
