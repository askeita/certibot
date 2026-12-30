<?php

declare(strict_types=1);

namespace App\Learning\Domain;

final class LearnModePlanner
{
    /** @param list<ConceptMastery> $masteries */
    public function next(ConceptGraph $graph, array $masteries, \DateTimeImmutable $now): ?LearnItem
    {
        $byConcept = [];
        foreach ($masteries as $mastery) {
            $byConcept[$mastery->conceptId()] = $mastery;
        }

        $mostOverdue = null;
        foreach ($graph->topologicalOrder() as $conceptId) {
            $mastery = $byConcept[$conceptId] ?? null;
            if (null !== $mastery && $mastery->isDueAt($now)
                && (null === $mostOverdue || $mastery->nextReviewAt() < $mostOverdue->nextReviewAt())) {
                $mostOverdue = $mastery;
            }
        }
        if (null !== $mostOverdue) {
            return new LearnItem($mostOverdue->conceptId(), LearnItemKind::Review);
        }

        foreach ($graph->topologicalOrder() as $conceptId) {
            if (isset($byConcept[$conceptId])) {
                continue;
            }
            $unlocked = array_all(
                $graph->prerequisitesOf($conceptId),
                static fn (string $p): bool => isset($byConcept[$p]) && $byConcept[$p]->isMastered(),
            );
            if ($unlocked) {
                return new LearnItem($conceptId, LearnItemKind::New);
            }
        }

        return null;
    }
}
