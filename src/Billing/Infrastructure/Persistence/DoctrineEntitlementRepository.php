<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Persistence;

use App\Billing\Domain\Entitlement;
use App\Billing\Domain\Repository\EntitlementRepository;
use Doctrine\ODM\MongoDB\DocumentManager;

final readonly class DoctrineEntitlementRepository implements EntitlementRepository
{
    public function __construct(private DocumentManager $documentManager)
    {
    }

    public function findByProviderReference(string $providerReference): ?Entitlement
    {
        return $this->documentManager->getRepository(Entitlement::class)->findOneBy(['providerReference' => $providerReference]);
    }

    public function findByUser(string $userId): array
    {
        return array_values($this->documentManager->getRepository(Entitlement::class)->findBy(['userId' => $userId]));
    }

    public function save(Entitlement $entitlement): void
    {
        $this->documentManager->persist($entitlement);
        $this->documentManager->flush();
    }
}
