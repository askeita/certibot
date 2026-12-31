<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Application\Port\TrackAccessChecker;

final class FakeTrackAccessChecker implements TrackAccessChecker
{
    public function __construct(public bool $allowed = true)
    {
    }

    public function canAccess(string $userId, string $trackId, \DateTimeImmutable $at): bool
    {
        return $this->allowed;
    }
}
