<?php

declare(strict_types=1);

namespace App\Billing\Application;

use App\Billing\Application\Api\AccessChecker;
use App\Billing\Domain\AccessPolicy;
use App\Billing\Domain\Repository\EntitlementRepository;

final readonly class EntitlementAccessChecker implements AccessChecker
{
    public function __construct(
        private EntitlementRepository $entitlements,
        private AccessPolicy $policy = new AccessPolicy(),
    ) {
    }

    public function canAccessTrack(string $userId, string $trackId, \DateTimeImmutable $at): bool
    {
        return $this->policy->canAccessTrack($this->entitlements->findByUser($userId), $trackId, $at);
    }
}
