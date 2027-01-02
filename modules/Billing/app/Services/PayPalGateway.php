<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Contracts\PaymentGateway;
use Modules\Billing\Data\CheckoutRequestData;
use Modules\Billing\Data\CheckoutSessionData;
use Modules\Billing\Data\MoneyData;
use Modules\Billing\Data\PaymentVerificationData;
use Modules\Billing\Data\WebhookVerificationResult;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Core\Contracts\SettingsRepository;
use RuntimeException;

final class PayPalGateway implements PaymentGateway
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): PaymentGatewayDriver
    {
        return PaymentGatewayDriver::PayPal;
    }

    public function isEnabled(): bool
    {
        $enabled = (bool) $this->settings->get('billing.paypal_enabled', config('billing.paypal.enabled', false));

        return $enabled && $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function initiateCheckout(CheckoutRequestData $request): CheckoutSessionData
    {
        $token = $this->accessToken();

        $response = Http::withToken($token)
            ->withHeaders([
                'PayPal-Request-Id' => $request->idempotencyKey,
            ])
            ->timeout(15)
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => $request->invoiceNumber,
                        'custom_id' => $request->invoicePublicId,
                        'description' => "{$request->planName} ({$request->billingCycle->label()})",
                        'amount' => [
                            'currency_code' => strtoupper($request->amount->currency),
                            'value' => $request->amount->toMajorDecimalString(),
                        ],
                    ],
                ],
                'application_context' => [
                    'return_url' => $request->returnUrl,
                    'cancel_url' => $request->cancelUrl,
                    'user_action' => 'PAY_NOW',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to create PayPal checkout order (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $orderId = (string) ($body['id'] ?? '');
        $approveUrl = null;

        $links = is_array($body['links'] ?? null) ? $body['links'] : [];
        foreach ($links as $link) {
            if (is_array($link) && ($link['rel'] ?? null) === 'approve' && is_string($link['href'] ?? null)) {
                $approveUrl = $link['href'];
                break;
            }
        }

        if ($orderId === '' || $approveUrl === null) {
            throw new RuntimeException('PayPal order response did not include an approval link.');
        }

        return new CheckoutSessionData(
            status: PaymentStatus::Initiated,
            redirectUrl: $approveUrl,
            gatewayReference: $orderId,
            payload: ['order_id' => $orderId, 'status' => $body['status'] ?? 'CREATED'],
        );
    }

    public function captureOrVerify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationData
    {
        $orderId = (string) ($callbackPayload['token'] ?? $transaction->gateway_reference ?? '');

        if ($orderId === '') {
            return new PaymentVerificationData(false, null, 0, $transaction->currency, 'Missing PayPal order token.');
        }

        $token = $this->accessToken();

        $response = Http::withToken($token)
            ->withHeaders(['PayPal-Request-Id' => 'cap-'.$transaction->idempotency_key])
            ->timeout(15)
            ->post($this->baseUrl()."/v2/checkout/orders/{$orderId}/capture", []);

        if (! $response->successful()) {
            return new PaymentVerificationData(false, $orderId, 0, $transaction->currency, 'PayPal capture failed (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $status = strtoupper((string) ($body['status'] ?? ''));

        $captureAmount = $body['purchase_units'][0]['payments']['captures'][0]['amount'] ?? null;
        $valueStr = is_array($captureAmount) ? (string) ($captureAmount['value'] ?? '0.00') : '0.00';
        $currency = is_array($captureAmount) ? strtoupper((string) ($captureAmount['currency_code'] ?? $transaction->currency)) : $transaction->currency;
        $minor = MoneyData::fromMajorDecimalString($valueStr);

        return new PaymentVerificationData(
            succeeded: $status === 'COMPLETED',
            gatewayReference: $orderId,
            verifiedAmountMinor: $minor,
            verifiedCurrency: $currency,
            failureReason: $status === 'COMPLETED' ? null : "Unexpected PayPal order status: {$status}",
            rawPayload: ['order_id' => $orderId, 'status' => $status],
        );
    }

    public function verifyWebhookSignature(Request $request): WebhookVerificationResult
    {
        $webhookId = trim((string) $this->settings->get('billing.paypal_webhook_id', config('billing.paypal.webhook_id', '')));
        $transmissionId = (string) $request->header('PAYPAL-TRANSMISSION-ID', '');
        $transmissionTime = (string) $request->header('PAYPAL-TRANSMISSION-TIME', '');
        $certUrl = (string) $request->header('PAYPAL-CERT-URL', '');
        $authAlgo = (string) $request->header('PAYPAL-AUTH-ALGO', '');
        $transmissionSig = (string) $request->header('PAYPAL-TRANSMISSION-SIG', '');

        if ($webhookId === '' || $transmissionId === '' || $transmissionTime === '' || $certUrl === '' || $authAlgo === '' || $transmissionSig === '') {
            return new WebhookVerificationResult(valid: false, failureReason: 'Missing required PayPal webhook verification headers or webhook ID.');
        }

        /** @var array<string, mixed> $event */
        $event = $request->json()->all();

        $verifyResponse = Http::withToken($this->accessToken())
            ->timeout(15)
            ->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
                'transmission_id' => $transmissionId,
                'transmission_time' => $transmissionTime,
                'cert_url' => $certUrl,
                'auth_algo' => $authAlgo,
                'transmission_sig' => $transmissionSig,
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ]);

        if (! $verifyResponse->successful() || strtoupper((string) $verifyResponse->json('verification_status')) !== 'SUCCESS') {
            return new WebhookVerificationResult(valid: false, failureReason: 'PayPal webhook signature verification failed.');
        }

        $eventId = (string) ($event['id'] ?? '');
        $eventType = (string) ($event['event_type'] ?? '');
        $resource = is_array($event['resource'] ?? null) ? $event['resource'] : [];
        $orderId = (string) ($resource['supplementary_data']['related_ids']['order_id'] ?? $resource['id'] ?? '');

        $amountNode = is_array($resource['amount'] ?? null)
            ? $resource['amount']
            : (is_array($resource['purchase_units'][0]['payments']['captures'][0]['amount'] ?? null)
                ? $resource['purchase_units'][0]['payments']['captures'][0]['amount']
                : (is_array($resource['purchase_units'][0]['amount'] ?? null)
                    ? $resource['purchase_units'][0]['amount']
                    : []));
        $amountMinor = isset($amountNode['value']) ? MoneyData::fromMajorDecimalString((string) $amountNode['value']) : null;
        $currency = isset($amountNode['currency_code']) ? strtoupper((string) $amountNode['currency_code']) : null;

        return new WebhookVerificationResult(
            valid: true,
            eventId: $eventId !== '' ? $eventId : $transmissionId,
            eventType: $eventType,
            gatewayReference: $orderId !== '' ? $orderId : null,
            amountMinor: $amountMinor,
            currency: $currency,
            isPaymentCompleted: in_array($eventType, ['PAYMENT.CAPTURE.COMPLETED', 'CHECKOUT.ORDER.COMPLETED'], true),
            payload: $event,
        );
    }

    public static function decimalStringToMinorUnits(string $value): int
    {
        return MoneyData::fromMajorDecimalString($value);
    }

    private function accessToken(): string
    {
        $sandbox = $this->isSandbox();
        $cacheKey = 'billing:paypal:token:'.($sandbox ? 'sandbox' : 'live');

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::withBasicAuth($this->clientId(), $this->clientSecret())
            ->asForm()
            ->timeout(15)
            ->post($this->baseUrl().'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('PayPal OAuth2 authentication failed (HTTP '.$response->status().').');
        }

        $token = (string) $response->json('access_token', '');
        $expiresIn = max(60, ((int) $response->json('expires_in', 300)) - 60);

        if ($token === '') {
            throw new RuntimeException('PayPal OAuth2 token response was empty.');
        }

        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }

    private function isSandbox(): bool
    {
        return (bool) $this->settings->get('billing.paypal_sandbox', config('billing.paypal.sandbox', true));
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->isSandbox()
            ? config('billing.paypal.sandbox_base_url', 'https://api-m.sandbox.paypal.com')
            : config('billing.paypal.live_base_url', 'https://api-m.paypal.com')), '/');
    }

    private function clientId(): string
    {
        return trim((string) $this->settings->get('billing.paypal_client_id', config('billing.paypal.client_id', '')));
    }

    private function clientSecret(): string
    {
        return trim((string) $this->settings->get('billing.paypal_client_secret', config('billing.paypal.client_secret', '')));
    }
}
