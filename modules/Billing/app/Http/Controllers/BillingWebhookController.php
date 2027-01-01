<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Billing\Actions\ProcessWebhookAction;
use Modules\Billing\Enums\PaymentGatewayDriver;

final class BillingWebhookController extends Controller
{
    public function __invoke(
        string $gateway,
        Request $request,
        ProcessWebhookAction $processor,
    ): JsonResponse {
        $driver = PaymentGatewayDriver::tryFrom($gateway);

        if ($driver === null) {
            return response()->json(['status' => 'error', 'message' => 'Unknown payment gateway.'], 404);
        }

        $result = $processor->execute($driver, $request);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
