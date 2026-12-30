<?php

declare(strict_types=1);

namespace App\Tests\Billing\Domain;

use App\Billing\Domain\AccessPolicy;
use App\Billing\Domain\Entitlement;
use App\Billing\Domain\EntitlementScope;
use App\Billing\Domain\Exception\InvalidEntitlement;
use PHPUnit\Framework\TestCase;

final class EntitlementTest extends TestCase
{
    private const START = '2026-01-01 00:00:00';

    private static function at(string $when): \DateTimeImmutable
    {
        return new \DateTimeImmutable($when);
    }

    private static function pass(?string $expires = '2026-02-01 00:00:00', string $track = 'symfony'): Entitlement
    {
        return Entitlement::grant('e1', 'u1', EntitlementScope::TrackPass, $track, self::at(self::START), null === $expires ? null : self::at($expires), 'order-1');
    }

    public function testValidityWindowIsStartInclusiveAndExpiryExclusive(): void
    {
        $e = self::pass();

        self::assertFalse($e->isActiveAt(self::at('2025-12-31 23:59:59')));
        self::assertTrue($e->isActiveAt(self::at(self::START)));
        self::assertTrue($e->isActiveAt(self::at('2026-01-31 23:59:59')));
        self::assertFalse($e->isActiveAt(self::at('2026-02-01 00:00:00')));
    }

    public function testLifetimeNeverExpires(): void
    {
        self::assertTrue(self::pass(null)->isActiveAt(self::at('2099-01-01')));
    }

    public function testRevokedIsInactiveAndRevokeIsIdempotent(): void
    {
        $e = self::pass();
        $e->revoke(self::at('2026-01-10'));
        $e->revoke(self::at('2026-01-20'));

        self::assertFalse($e->isActiveAt(self::at('2026-01-15')));
        self::assertEquals(self::at('2026-01-10'), $e->revokedAt());
    }

    public function testTrackPassOnlyGrantsItsTrack(): void
    {
        $e = self::pass();

        self::assertTrue($e->grantsAccessToTrack('symfony', self::at('2026-01-15')));
        self::assertFalse($e->grantsAccessToTrack('php', self::at('2026-01-15')));
        self::assertFalse($e->grantsAccessToTrack('symfony', self::at('2026-03-01')));
    }

    public function testAllAccessGrantsAnyTrack(): void
    {
        $e = Entitlement::grant('e1', 'u1', EntitlementScope::AllAccess, null, self::at(self::START), null, 'order-1');

        self::assertTrue($e->grantsAccessToTrack('anything', self::at('2026-01-15')));
    }

    public function testTrackPassRequiresTrack(): void
    {
        $this->expectException(InvalidEntitlement::class);
        Entitlement::grant('e1', 'u1', EntitlementScope::TrackPass, null, self::at(self::START), null, 'order-1');
    }

    public function testAllAccessRejectsTrack(): void
    {
        $this->expectException(InvalidEntitlement::class);
        Entitlement::grant('e1', 'u1', EntitlementScope::AllAccess, 'symfony', self::at(self::START), null, 'order-1');
    }

    public function testExpiryMustFollowStart(): void
    {
        $this->expectException(InvalidEntitlement::class);
        self::pass(self::START);
    }

    public function testPolicyUsesAnyActiveMatchingEntitlement(): void
    {
        $policy = new AccessPolicy();
        $now = self::at('2026-01-15');
        $expired = Entitlement::grant('e2', 'u1', EntitlementScope::AllAccess, null, self::at('2025-01-01'), self::at('2025-06-01'), 'order-2');
        $revoked = Entitlement::grant('e3', 'u1', EntitlementScope::AllAccess, null, self::at(self::START), null, 'order-3');
        $revoked->revoke(self::at('2026-01-02'));

        self::assertFalse($policy->canAccessTrack([], 'symfony', $now));
        self::assertFalse($policy->canAccessTrack([$expired, $revoked], 'symfony', $now));
        self::assertTrue($policy->canAccessTrack([$expired, self::pass()], 'symfony', $now));
        self::assertFalse($policy->canAccessTrack([self::pass()], 'php', $now));
        self::assertTrue($policy->canAccessTrack([self::pass(), Entitlement::grant('e4', 'u1', EntitlementScope::AllAccess, null, self::at(self::START), null, 'order-4')], 'php', $now));
    }
}
