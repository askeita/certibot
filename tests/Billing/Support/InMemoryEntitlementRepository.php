<?php

declare(strict_types=1);

namespace App\Tests\Billing\Support;

use App\Billing\Domain\Entitlement;
use App\Billing\Domain\Repository\EntitlementRepository;

final class InMemoryEntitlementRepository implements EntitlementRepository
{
    /** @var array<string, Entitlement> */
    private array $byId = [];

    public function findByProviderReference(string $providerReference): ?Entitlement
    {
        foreach ($this->byId as $entitlement) {
            if ($entitlement->providerReference() === $providerReference) {
                return $entitlement;
            }
        }

        return null;
    }

    public function findByUser(string $userId): array
    {
        return array_values(array_filter(
            $this->byId,
            static fn (Entitlement $e): bool => $e->userId() === $userId,
        ));
    }

    public function save(Entitlement $entitlement): void
    {
        $this->byId[$entitlement->id()] = $entitlement;
    }

    public function count(): int
    {
        return count($this->byId);
    }
}
