<?php

declare(strict_types=1);

namespace App\Tests\Billing\Application;

use App\Billing\Application\EntitlementAccessChecker;
use App\Billing\Application\Handler\ProcessPaymentEventHandler;
use App\Billing\Application\Port\PaymentEvent;
use App\Billing\Application\Port\PaymentEventType;
use App\Billing\Domain\EntitlementScope;
use App\Tests\Billing\Support\InMemoryEntitlementRepository;
use App\Tests\Shared\FrozenClock;
use App\Tests\Shared\SequentialIdGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

final class ProcessPaymentEventHandlerTest extends TestCase
{
    private InMemoryEntitlementRepository $repository;
    private FrozenClock $clock;
    private ProcessPaymentEventHandler $handler;
    /** @var list<string> */
    private array $warnings = [];

    protected function setUp(): void
    {
        $this->repository = new InMemoryEntitlementRepository();
        $this->clock = new FrozenClock('2026-01-15 12:00:00');
        $logger = new class($this->warnings) extends AbstractLogger {
            /** @param list<string> $warnings */
            public function __construct(private array &$warnings)
            {
            }

            public function log(mixed $level, string|\Stringable $message, array $context = []): void
            {
                $this->warnings[] = (string) $message;
            }
        };
        $this->handler = new ProcessPaymentEventHandler($this->repository, $this->clock, new SequentialIdGenerator(), $logger);
    }

    private function event(PaymentEventType $type = PaymentEventType::OrderPaid, ?int $days = 30, string $reference = 'order-1'): PaymentEvent
    {
        return new PaymentEvent($type, $reference, 'u1', EntitlementScope::TrackPass, 'symfony', new \DateTimeImmutable('2026-01-10 00:00:00'), $days);
    }

    public function testPaidOrderGrantsEntitlementForTheDuration(): void
    {
        ($this->handler)($this->event());

        $entitlement = $this->repository->findByProviderReference('order-1');
        self::assertNotNull($entitlement);
        self::assertSame('id-1', $entitlement->id());
        self::assertEquals(new \DateTimeImmutable('2026-01-10'), $entitlement->startsAt());
        self::assertEquals(new \DateTimeImmutable('2026-02-09'), $entitlement->expiresAt());
    }

    public function testNullDurationIsLifetime(): void
    {
        ($this->handler)($this->event(days: null));

        self::assertNull($this->repository->findByProviderReference('order-1')?->expiresAt());
    }

    public function testWebhookRetryDoesNotCreateDuplicate(): void
    {
        ($this->handler)($this->event());
        ($this->handler)($this->event());

        self::assertSame(1, $this->repository->count());
    }

    public function testRefundRevokesEntitlement(): void
    {
        ($this->handler)($this->event());
        $this->clock->advance('+1 day');
        ($this->handler)($this->event(PaymentEventType::OrderRefunded));

        $entitlement = $this->repository->findByProviderReference('order-1');
        self::assertEquals($this->clock->now(), $entitlement?->revokedAt());
        self::assertFalse($entitlement->isActiveAt($this->clock->now()));
    }

    public function testRefundOfUnknownOrderIsLoggedNoOp(): void
    {
        ($this->handler)($this->event(PaymentEventType::OrderRefunded, reference: 'ghost'));

        self::assertSame(0, $this->repository->count());
        self::assertCount(1, $this->warnings);
    }

    public function testAccessCheckerReflectsGrantsAndRefunds(): void
    {
        $checker = new EntitlementAccessChecker($this->repository);
        $at = new \DateTimeImmutable('2026-01-15');

        self::assertFalse($checker->canAccessTrack('u1', 'symfony', $at));

        ($this->handler)($this->event());
        self::assertTrue($checker->canAccessTrack('u1', 'symfony', $at));
        self::assertFalse($checker->canAccessTrack('u1', 'php', $at));
        self::assertFalse($checker->canAccessTrack('u2', 'symfony', $at));

        ($this->handler)($this->event(PaymentEventType::OrderRefunded));
        self::assertFalse($checker->canAccessTrack('u1', 'symfony', $at));
    }
}
