<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Domain\ConceptMastery;
use App\Learning\Domain\Repository\ConceptMasteryRepository;

final class InMemoryConceptMasteryRepository implements ConceptMasteryRepository
{
    /** @var array<string, ConceptMastery> */
    public array $items = [];

    public function find(string $userId, string $conceptId): ?ConceptMastery
    {
        return $this->items[$userId.'|'.$conceptId] ?? null;
    }

    public function findByUserAndConcepts(string $userId, array $conceptIds): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (ConceptMastery $m): bool => $m->userId() === $userId && \in_array($m->conceptId(), $conceptIds, true),
        ));
    }

    public function save(ConceptMastery $mastery): void
    {
        $this->items[$mastery->userId().'|'.$mastery->conceptId()] = $mastery;
    }
}
