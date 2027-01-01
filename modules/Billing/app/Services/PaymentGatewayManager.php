<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use InvalidArgumentException;
use Modules\Billing\Contracts\PaymentGateway;
use Modules\Billing\Enums\PaymentGatewayDriver;

final class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    /**
     * @param  iterable<PaymentGateway>  $gateways
     */
    public function __construct(iterable $gateways)
    {
        foreach ($gateways as $gateway) {
            $this->gateways[$gateway->driver()->value] = $gateway;
        }
    }

    public function driver(PaymentGatewayDriver $driver): PaymentGateway
    {
        if (! isset($this->gateways[$driver->value])) {
            throw new InvalidArgumentException("Payment gateway [{$driver->value}] is not registered.");
        }

        return $this->gateways[$driver->value];
    }

    /**
     * @return list<PaymentGateway>
     */
    public function enabledGateways(): array
    {
        return array_values(array_filter(
            $this->gateways,
            static fn (PaymentGateway $gateway): bool => $gateway->isEnabled(),
        ));
    }
}
