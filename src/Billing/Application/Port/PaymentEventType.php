<?php

declare(strict_types=1);

namespace App\Billing\Application\Port;

enum PaymentEventType: string
{
    case OrderPaid = 'ORDER_PAID';
    case OrderRefunded = 'ORDER_REFUNDED';
}
