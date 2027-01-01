<?php

declare(strict_types=1);

return [
    'name' => 'Billing',

    'default_currency' => env('BILLING_CURRENCY', 'BDT'),
    'invoice_prefix' => env('BILLING_INVOICE_PREFIX', 'JPH'),
    'tax_bps' => (int) env('BILLING_TAX_BPS', 0),
    'receipt_disk' => env('BILLING_RECEIPT_DISK', 'local'),
    'receipt_max_kb' => (int) env('BILLING_RECEIPT_MAX_KB', 5120),

    'paypal' => [
        'enabled' => (bool) env('PAYPAL_ENABLED', false),
        'sandbox' => (bool) env('PAYPAL_SANDBOX', true),
        'sandbox_base_url' => env('PAYPAL_SANDBOX_URL', 'https://api-m.sandbox.paypal.com'),
        'live_base_url' => env('PAYPAL_LIVE_URL', 'https://api-m.paypal.com'),
        'client_id' => env('PAYPAL_CLIENT_ID', ''),
        'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID', ''),
        'currency' => env('PAYPAL_CURRENCY', 'USD'),
    ],

    'bkash' => [
        'enabled' => (bool) env('BKASH_ENABLED', false),
        'sandbox' => (bool) env('BKASH_SANDBOX', true),
        'sandbox_base_url' => env('BKASH_SANDBOX_URL', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'),
        'live_base_url' => env('BKASH_LIVE_URL', 'https://tokenized.pay.bka.sh/v1.2.0-beta'),
        'app_key' => env('BKASH_APP_KEY', ''),
        'app_secret' => env('BKASH_APP_SECRET', ''),
        'username' => env('BKASH_USERNAME', ''),
        'password' => env('BKASH_PASSWORD', ''),
        'webhook_secret' => env('BKASH_WEBHOOK_SECRET', ''),
        'currency' => env('BKASH_CURRENCY', 'BDT'),
    ],

    'bank_transfer' => [
        'enabled' => (bool) env('BANK_TRANSFER_ENABLED', true),
        'instructions' => env(
            'BANK_TRANSFER_INSTRUCTIONS',
            "Bank: Dutch-Bangla Bank PLC\nAccount Name: JoypurHost\nAccount Number: Configure in /admin/billing-settings\nReference: Include your Invoice Number.",
        ),
    ],
];
