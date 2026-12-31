<?php

declare(strict_types=1);

namespace App\Billing\Domain;

final class AccessPolicy
{
    /** @param list<Entitlement> $entitlements all entitlements of one user */
    public function canAccessTrack(array $entitlements, string $trackId, \DateTimeImmutable $at): bool
    {
        foreach ($entitlements as $entitlement) {
            if ($entitlement->grantsAccessToTrack($trackId, $at)) {
                return true;
            }
        }

        return false;
    }
}
