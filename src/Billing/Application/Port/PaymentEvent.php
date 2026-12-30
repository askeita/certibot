<?php

declare(strict_types=1);

namespace App\Billing\Application\Port;

use App\Billing\Domain\EntitlementScope;

/** Provider-neutral payment event, as produced by a PaymentWebhookParser adapter. */
final readonly class PaymentEvent
{
    public function __construct(
        public PaymentEventType $type,
        public string $providerReference,
        public string $userId,
        public EntitlementScope $scope,
        public ?string $trackId,
        public \DateTimeImmutable $occurredAt,
        public ?int $durationDays,
    ) {
    }
}
