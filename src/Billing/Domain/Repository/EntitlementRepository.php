<?php

declare(strict_types=1);

namespace App\Billing\Domain\Repository;

use App\Billing\Domain\Entitlement;

interface EntitlementRepository
{
    public function findByProviderReference(string $providerReference): ?Entitlement;

    /** @return list<Entitlement> */
    public function findByUser(string $userId): array;

    public function save(Entitlement $entitlement): void;
}
