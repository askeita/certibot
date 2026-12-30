<?php

declare(strict_types=1);

namespace App\Billing\Application\Port;

use App\Billing\Application\Exception\InvalidWebhook;

/** Port: authenticates and translates a payment provider webhook into a PaymentEvent. */
interface PaymentWebhookParser
{
    /**
     * @param array<string, string> $headers
     *
     * @throws InvalidWebhook bad signature, malformed payload or unsupported event
     */
    public function parse(string $rawBody, array $headers): PaymentEvent;
}
