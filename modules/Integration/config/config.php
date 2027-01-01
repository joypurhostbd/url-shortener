<?php

declare(strict_types=1);

return [
    'name' => 'Integration',

    'webhook_timeout_seconds' => (int) env('INTEGRATION_WEBHOOK_TIMEOUT', 10),
    'max_webhooks_per_user' => (int) env('INTEGRATION_MAX_WEBHOOKS', 20),

    'slack' => [
        'enabled' => (bool) env('SLACK_INTEGRATION_ENABLED', false),
        'signing_secret' => env('SLACK_SIGNING_SECRET', ''),
    ],
];
