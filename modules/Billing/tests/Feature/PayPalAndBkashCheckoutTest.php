<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Actions\StartCheckoutAction;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\BillingWebhookEvent;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Core\Contracts\SettingsRepository;

beforeEach(function (): void {
    $this->seed(BillingPlanSeeder::class);
});

it('completes PayPal REST v2 checkout, callback capture, and idempotent signed webhooks', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('billing.paypal_enabled', true);
    $settings->set('billing.paypal_sandbox', true);
    $settings->set('billing.paypal_client_id', 'pp-test-client');
    $settings->set('billing.paypal_client_secret', 'pp-test-secret', encrypt: true);
    $settings->set('billing.paypal_webhook_id', 'WH-TEST-999');

    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'pp_token_123', 'expires_in' => 3600], 200),
        '*/v2/checkout/orders' => Http::response([
            'id' => 'ORDER-PP-1001',
            'status' => 'CREATED',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-PP-1001'],
            ],
        ], 201),
        '*/v2/checkout/orders/ORDER-PP-1001/capture' => Http::response([
            'id' => 'ORDER-PP-1001',
            'status' => 'COMPLETED',
            'purchase_units' => [
                [
                    'payments' => [
                        'captures' => [
                            ['amount' => ['currency_code' => 'USD', 'value' => '9.00']],
                        ],
                    ],
                ],
            ],
        ], 201),
        '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
    ]);

    $user = User::factory()->create();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $result = app(StartCheckoutAction::class)->execute(
        user: $user,
        plan: $proPlan,
        cycle: BillingCycle::Monthly,
        driver: PaymentGatewayDriver::PayPal,
    );

    expect($result['session']->redirectUrl)->toBe('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-PP-1001')
        ->and($result['transaction']->gateway_reference)->toBe('ORDER-PP-1001')
        ->and($result['invoice']->currency)->toBe('USD')
        ->and($result['invoice']->total_minor)->toBe(900);

    // Callback capture activates subscription
    $this->actingAs($user)
        ->get(route('billing.callback', [
            'gateway' => 'paypal',
            'transaction' => $result['transaction']->public_id,
            'token' => 'ORDER-PP-1001',
        ]))
        ->assertRedirect(route('billing.index'));

    expect($result['invoice']->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($result['transaction']->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and(Subscription::query()->where('user_id', $user->id)->count())->toBe(1);

    // Unsigned webhook rejected (fail-closed)
    $this->postJson('/webhooks/billing/paypal', ['id' => 'EVT-UNSIGNED'])
        ->assertStatus(401);

    // Signed webhook processed once and deduplicated on replay
    $webhookPayload = [
        'id' => 'WH-EVT-1001',
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [
            'id' => 'CAP-1001',
            'amount' => ['currency_code' => 'USD', 'value' => '9.00'],
            'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-PP-1001']],
        ],
    ];
    $headers = [
        'PAYPAL-TRANSMISSION-ID' => 'trans-1',
        'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
        'PAYPAL-CERT-URL' => 'https://api.sandbox.paypal.com/cert.pem',
        'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
        'PAYPAL-TRANSMISSION-SIG' => 'sig-valid',
    ];

    $this->postJson('/webhooks/billing/paypal', $webhookPayload, $headers)
        ->assertOk()
        ->assertJsonPath('status', 'processed');

    $this->postJson('/webhooks/billing/paypal', $webhookPayload, $headers)
        ->assertOk()
        ->assertJsonPath('status', 'duplicate');

    expect(Subscription::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(BillingWebhookEvent::query()->where('event_id', 'WH-EVT-1001')->count())->toBe(1);
});

it('completes bKash Tokenized checkout, callback execution, and HMAC-verified webhooks', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('billing.bkash_enabled', true);
    $settings->set('billing.bkash_sandbox', true);
    $settings->set('billing.bkash_app_key', 'bk-app-key');
    $settings->set('billing.bkash_app_secret', 'bk-app-secret', encrypt: true);
    $settings->set('billing.bkash_username', 'bk-user');
    $settings->set('billing.bkash_password', 'bk-pass', encrypt: true);
    $settings->set('billing.bkash_webhook_secret', 'bk-wh-secret-2027', encrypt: true);

    Http::fake([
        '*/tokenized/checkout/token/grant' => Http::response(['id_token' => 'bk_id_token_xyz', 'expires_in' => 3600], 200),
        '*/tokenized/checkout/create' => Http::response([
            'paymentID' => 'TR0011BKASH99',
            'bkashURL' => 'https://sandbox.payment.bkash.com/?paymentId=TR0011BKASH99',
            'statusCode' => '0000',
        ], 200),
        '*/tokenized/checkout/execute' => Http::response([
            'paymentID' => 'TR0011BKASH99',
            'trxID' => 'BKTRX778899',
            'transactionStatus' => 'Completed',
            'amount' => '999.00',
            'currency' => 'BDT',
        ], 200),
    ]);

    $user = User::factory()->create();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $result = app(StartCheckoutAction::class)->execute(
        user: $user,
        plan: $proPlan,
        cycle: BillingCycle::Monthly,
        driver: PaymentGatewayDriver::Bkash,
    );

    expect($result['session']->redirectUrl)->toBe('https://sandbox.payment.bkash.com/?paymentId=TR0011BKASH99')
        ->and($result['invoice']->currency)->toBe('BDT')
        ->and($result['invoice']->total_minor)->toBe(99900);

    // Invalid HMAC webhook rejected
    $body = json_encode([
        'eventId' => 'BK-EVT-500',
        'paymentID' => 'TR0011BKASH99',
        'transactionStatus' => 'Completed',
        'amount' => '999.00',
        'currency' => 'BDT',
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', '/webhooks/billing/bkash', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_BKASH_SIGNATURE' => 'forged-signature',
    ], $body)->assertStatus(401);

    // Valid HMAC webhook activates subscription idempotently
    $validSig = hash_hmac('sha256', $body, 'bk-wh-secret-2027');

    $this->call('POST', '/webhooks/billing/bkash', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_BKASH_SIGNATURE' => $validSig,
    ], $body)->assertOk()->assertJsonPath('status', 'processed');

    $this->call('POST', '/webhooks/billing/bkash', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_BKASH_SIGNATURE' => $validSig,
    ], $body)->assertOk()->assertJsonPath('status', 'duplicate');

    expect($result['invoice']->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and(Subscription::query()->where('user_id', $user->id)->count())->toBe(1);
});
