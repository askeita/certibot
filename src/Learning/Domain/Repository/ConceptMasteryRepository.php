<?php

declare(strict_types=1);

namespace App\Learning\Domain\Repository;

use App\Learning\Domain\ConceptMastery;

interface ConceptMasteryRepository
{
    public function find(string $userId, string $conceptId): ?ConceptMastery;

    /**
     * @param list<string> $conceptIds
     *
     * @return list<ConceptMastery>
     */
    public function findByUserAndConcepts(string $userId, array $conceptIds): array;

    public function save(ConceptMastery $mastery): void;
}
