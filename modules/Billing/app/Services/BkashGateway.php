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

final class BkashGateway implements PaymentGateway
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): PaymentGatewayDriver
    {
        return PaymentGatewayDriver::Bkash;
    }

    public function isEnabled(): bool
    {
        $enabled = (bool) $this->settings->get('billing.bkash_enabled', config('billing.bkash.enabled', false));

        return $enabled
            && $this->appKey() !== ''
            && $this->appSecret() !== ''
            && $this->username() !== ''
            && $this->password() !== '';
    }

    public function initiateCheckout(CheckoutRequestData $request): CheckoutSessionData
    {
        $idToken = $this->grantToken();

        $response = Http::withHeaders([
            'Authorization' => $idToken,
            'X-APP-Key' => $this->appKey(),
        ])
            ->timeout(15)
            ->post($this->baseUrl().'/tokenized/checkout/create', [
                'mode' => '0011',
                'payerReference' => (string) $request->userId,
                'callbackURL' => $request->returnUrl,
                'amount' => $request->amount->toMajorDecimalString(),
                'currency' => strtoupper($request->amount->currency),
                'intent' => 'sale',
                'merchantInvoiceNumber' => $request->invoiceNumber,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to create bKash tokenized payment (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $paymentId = (string) ($body['paymentID'] ?? '');
        $bkashUrl = (string) ($body['bkashURL'] ?? '');

        if ($paymentId === '' || $bkashUrl === '') {
            $msg = (string) ($body['statusMessage'] ?? 'Missing paymentID or bkashURL from bKash.');
            throw new RuntimeException("bKash payment creation failed: {$msg}");
        }

        return new CheckoutSessionData(
            status: PaymentStatus::Initiated,
            redirectUrl: $bkashUrl,
            gatewayReference: $paymentId,
            payload: ['payment_id' => $paymentId, 'status_code' => $body['statusCode'] ?? '0000'],
        );
    }

    public function captureOrVerify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationData
    {
        $paymentId = (string) ($callbackPayload['paymentID'] ?? $transaction->gateway_reference ?? '');
        $callbackStatus = strtolower((string) ($callbackPayload['status'] ?? 'success'));

        if ($paymentId === '') {
            return new PaymentVerificationData(false, null, 0, $transaction->currency, 'Missing bKash paymentID.');
        }

        if ($callbackStatus !== '' && $callbackStatus !== 'success') {
            return new PaymentVerificationData(false, $paymentId, 0, $transaction->currency, "bKash payment was {$callbackStatus}.");
        }

        $idToken = $this->grantToken();

        $response = Http::withHeaders([
            'Authorization' => $idToken,
            'X-APP-Key' => $this->appKey(),
        ])
            ->timeout(15)
            ->post($this->baseUrl().'/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
            ]);

        if (! $response->successful()) {
            return new PaymentVerificationData(false, $paymentId, 0, $transaction->currency, 'bKash execute call failed (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $trxStatus = (string) ($body['transactionStatus'] ?? '');
        $amountMinor = MoneyData::fromMajorDecimalString((string) ($body['amount'] ?? '0.00'));
        $currency = strtoupper((string) ($body['currency'] ?? $transaction->currency));

        return new PaymentVerificationData(
            succeeded: $trxStatus === 'Completed',
            gatewayReference: $paymentId,
            verifiedAmountMinor: $amountMinor,
            verifiedCurrency: $currency,
            failureReason: $trxStatus === 'Completed' ? null : (string) ($body['statusMessage'] ?? "Unexpected bKash status: {$trxStatus}"),
            rawPayload: [
                'payment_id' => $paymentId,
                'trx_id' => $body['trxID'] ?? null,
                'transaction_status' => $trxStatus,
            ],
        );
    }

    public function verifyWebhookSignature(Request $request): WebhookVerificationResult
    {
        $secret = trim((string) $this->settings->get('billing.bkash_webhook_secret', config('billing.bkash.webhook_secret', '')));
        $signature = trim((string) $request->header('X-Bkash-Signature', ''));

        if ($secret === '' || $signature === '') {
            return new WebhookVerificationResult(valid: false, failureReason: 'Missing bKash webhook secret or X-Bkash-Signature header.');
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return new WebhookVerificationResult(valid: false, failureReason: 'Invalid bKash webhook HMAC signature.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $paymentId = (string) ($payload['paymentID'] ?? '');
        $eventId = (string) ($payload['eventId'] ?? $payload['trxID'] ?? $paymentId);
        $status = (string) ($payload['transactionStatus'] ?? $payload['status'] ?? '');
        $amountMinor = isset($payload['amount']) ? MoneyData::fromMajorDecimalString((string) $payload['amount']) : null;
        $currency = isset($payload['currency']) ? strtoupper((string) $payload['currency']) : 'BDT';

        return new WebhookVerificationResult(
            valid: $eventId !== '',
            eventId: $eventId !== '' ? $eventId : null,
            eventType: (string) ($payload['eventType'] ?? 'bkash.payment.update'),
            gatewayReference: $paymentId !== '' ? $paymentId : null,
            amountMinor: $amountMinor,
            currency: $currency,
            isPaymentCompleted: strcasecmp($status, 'Completed') === 0,
            failureReason: $eventId !== '' ? null : 'Missing bKash event identifier.',
            payload: $payload,
        );
    }

    private function grantToken(): string
    {
        $sandbox = $this->isSandbox();
        $cacheKey = 'billing:bkash:token:'.($sandbox ? 'sandbox' : 'live');

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::withHeaders([
            'username' => $this->username(),
            'password' => $this->password(),
        ])
            ->timeout(15)
            ->post($this->baseUrl().'/tokenized/checkout/token/grant', [
                'app_key' => $this->appKey(),
                'app_secret' => $this->appSecret(),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('bKash token grant failed (HTTP '.$response->status().').');
        }

        $token = (string) $response->json('id_token', '');
        $expiresIn = max(60, ((int) $response->json('expires_in', 3600)) - 120);

        if ($token === '') {
            throw new RuntimeException('bKash token grant returned an empty id_token.');
        }

        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }

    private function isSandbox(): bool
    {
        return (bool) $this->settings->get('billing.bkash_sandbox', config('billing.bkash.sandbox', true));
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->isSandbox()
            ? config('billing.bkash.sandbox_base_url', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta')
            : config('billing.bkash.live_base_url', 'https://tokenized.pay.bka.sh/v1.2.0-beta')), '/');
    }

    private function appKey(): string
    {
        return trim((string) $this->settings->get('billing.bkash_app_key', config('billing.bkash.app_key', '')));
    }

    private function appSecret(): string
    {
        return trim((string) $this->settings->get('billing.bkash_app_secret', config('billing.bkash.app_secret', '')));
    }

    private function username(): string
    {
        return trim((string) $this->settings->get('billing.bkash_username', config('billing.bkash.username', '')));
    }

    private function password(): string
    {
        return trim((string) $this->settings->get('billing.bkash_password', config('billing.bkash.password', '')));
    }
}
