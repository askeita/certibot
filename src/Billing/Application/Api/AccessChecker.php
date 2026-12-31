<?php

declare(strict_types=1);

namespace App\Billing\Application\Api;

/** Public API of the Billing context: the only entry point other contexts may use. */
interface AccessChecker
{
    public function canAccessTrack(string $userId, string $trackId, \DateTimeImmutable $at): bool;
}
