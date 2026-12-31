<?php

declare(strict_types=1);

namespace App\Billing\Domain;

use App\Billing\Domain\Exception\InvalidEntitlement;

/**
 * Right of a user to study one track (TRACK_PASS) or every track (ALL_ACCESS),
 * for a time window or for life (expiresAt = null). providerReference ties it to the
 * payment provider order and makes webhook processing idempotent.
 */
final class Entitlement
{
    private function __construct(
        private string $id,
        private string $userId,
        private EntitlementScope $scope,
        private ?string $trackId,
        private \DateTimeImmutable $startsAt,
        private ?\DateTimeImmutable $expiresAt,
        private string $providerReference,
        private ?\DateTimeImmutable $revokedAt = null,
    ) {
    }

    public static function grant(
        string $id,
        string $userId,
        EntitlementScope $scope,
        ?string $trackId,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $expiresAt,
        string $providerReference,
    ): self {
        if ('' === $userId || '' === $providerReference) {
            throw new InvalidEntitlement('An entitlement needs a user and a provider reference.');
        }
        if (EntitlementScope::TrackPass === $scope && (null === $trackId || '' === $trackId)) {
            throw new InvalidEntitlement('A track pass must target a track.');
        }
        if (EntitlementScope::AllAccess === $scope && null !== $trackId) {
            throw new InvalidEntitlement('An all-access entitlement must not target a track.');
        }
        if (null !== $expiresAt && $expiresAt <= $startsAt) {
            throw new InvalidEntitlement('An entitlement must expire after it starts.');
        }

        return new self($id, $userId, $scope, $trackId, $startsAt, $expiresAt, $providerReference);
    }

    public function isActiveAt(\DateTimeImmutable $at): bool
    {
        return null === $this->revokedAt
            && $this->startsAt <= $at
            && (null === $this->expiresAt || $at < $this->expiresAt);
    }

    public function grantsAccessToTrack(string $trackId, \DateTimeImmutable $at): bool
    {
        if (!$this->isActiveAt($at)) {
            return false;
        }

        return EntitlementScope::AllAccess === $this->scope || $this->trackId === $trackId;
    }

    public function revoke(\DateTimeImmutable $at): void
    {
        $this->revokedAt ??= $at;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function scope(): EntitlementScope
    {
        return $this->scope;
    }

    public function trackId(): ?string
    {
        return $this->trackId;
    }

    public function startsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function expiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function providerReference(): string
    {
        return $this->providerReference;
    }

    public function revokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }
}
