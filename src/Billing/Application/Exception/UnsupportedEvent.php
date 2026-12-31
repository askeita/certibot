<?php

declare(strict_types=1);

namespace App\Billing\Application\Exception;

/** Authentic and well-formed webhook we deliberately do not act on (must not be retried). */
final class UnsupportedEvent extends InvalidWebhook
{
}
