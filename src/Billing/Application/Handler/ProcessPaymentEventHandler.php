<?php

declare(strict_types=1);

namespace App\Billing\Application\Handler;

use App\Billing\Application\Port\PaymentEvent;
use App\Billing\Application\Port\PaymentEventType;
use App\Billing\Domain\Entitlement;
use App\Billing\Domain\Repository\EntitlementRepository;
use App\Shared\Domain\Clock;
use App\Shared\Domain\IdGenerator;
use Psr\Log\LoggerInterface;

final readonly class ProcessPaymentEventHandler
{
    public function __construct(
        private EntitlementRepository $entitlements,
        private Clock $clock,
        private IdGenerator $ids,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(PaymentEvent $event): void
    {
        match ($event->type) {
            PaymentEventType::OrderPaid => $this->grant($event),
            PaymentEventType::OrderRefunded => $this->revoke($event),
        };
    }

    private function grant(PaymentEvent $event): void
    {
        // Providers retry webhooks: a known reference means this delivery was already processed.
        if (null !== $this->entitlements->findByProviderReference($event->providerReference)) {
            return;
        }

        $expiresAt = null === $event->durationDays
            ? null
            : $event->occurredAt->modify(sprintf('+%d days', $event->durationDays));

        $this->entitlements->save(Entitlement::grant(
            $this->ids->generate(),
            $event->userId,
            $event->scope,
            $event->trackId,
            $event->occurredAt,
            $expiresAt,
            $event->providerReference,
        ));
    }

    private function revoke(PaymentEvent $event): void
    {
        $entitlement = $this->entitlements->findByProviderReference($event->providerReference);
        if (null === $entitlement) {
            $this->logger->warning('Refund received for an unknown order.', ['provider_reference' => $event->providerReference]);

            return;
        }

        $entitlement->revoke($this->clock->now());
        $this->entitlements->save($entitlement);
    }
}
