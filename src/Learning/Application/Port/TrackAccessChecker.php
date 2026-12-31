<?php

declare(strict_types=1);

namespace App\Learning\Application\Port;

/** Port: whether the user's entitlements give access to the track at the given instant. */
interface TrackAccessChecker
{
    public function canAccess(string $userId, string $trackId, \DateTimeImmutable $at): bool;
}
