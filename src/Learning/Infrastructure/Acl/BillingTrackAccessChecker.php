<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Acl;

use App\Billing\Application\Api\AccessChecker;
use App\Learning\Application\Port\TrackAccessChecker;

final class BillingTrackAccessChecker implements TrackAccessChecker
{
    public function __construct(private readonly AccessChecker $access)
    {
    }

    public function canAccess(string $userId, string $trackId, \DateTimeImmutable $at): bool
    {
        return $this->access->canAccessTrack($userId, $trackId, $at);
    }
}
