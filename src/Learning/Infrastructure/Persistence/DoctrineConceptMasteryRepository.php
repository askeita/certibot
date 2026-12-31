<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Persistence;

use App\Learning\Domain\ConceptMastery;
use App\Learning\Domain\Repository\ConceptMasteryRepository;
use Doctrine\ODM\MongoDB\DocumentManager;

final class DoctrineConceptMasteryRepository implements ConceptMasteryRepository
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    public function find(string $userId, string $conceptId): ?ConceptMastery
    {
        return $this->documentManager->getRepository(ConceptMastery::class)
            ->findOneBy(['userId' => $userId, 'conceptId' => $conceptId]);
    }

    public function findByUserAndConcepts(string $userId, array $conceptIds): array
    {
        if ([] === $conceptIds) {
            return [];
        }

        $query = $this->documentManager->createQueryBuilder(ConceptMastery::class)
            ->field('userId')->equals($userId)
            ->field('conceptId')->in($conceptIds)
            ->getQuery();

        /** @var list<ConceptMastery> */
        return iterator_to_array($query->getIterator(), false);
    }

    public function save(ConceptMastery $mastery): void
    {
        $this->documentManager->persist($mastery);
        $this->documentManager->flush();
    }
}
