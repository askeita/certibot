<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidBlueprint;
use App\Content\Domain\Exception\NotFound;

/**
 * One official revision of an exam's skills outline:
 * track -> blueprint version -> domain (weight %) -> objective -> concept (prerequisites).
 */
final class BlueprintVersion
{
    private string $id;
    private string $trackId;
    private string $label;
    private int $durationMinutes;
    private float $passThresholdPercent;
    private int $questionCount;

    /** @var list<ExamDomain> */
    private array $domains;

    /** @param list<ExamDomain> $domains */
    public function __construct(
        string $trackId,
        string $label,
        int $durationMinutes,
        float $passThresholdPercent,
        int $questionCount,
        array $domains,
    ) {
        if ('' === trim($label)) {
            throw new InvalidBlueprint('A blueprint version needs a label (e.g. "2026-01").');
        }
        if ($durationMinutes < 1 || $questionCount < 1 || $passThresholdPercent <= 0.0 || $passThresholdPercent > 100.0) {
            throw new InvalidBlueprint('Duration, question count and pass threshold must be positive.');
        }
        self::assertConsistent($domains);

        $this->id = self::idFor($trackId, $label);
        $this->trackId = $trackId;
        $this->label = $label;
        $this->durationMinutes = $durationMinutes;
        $this->passThresholdPercent = $passThresholdPercent;
        $this->questionCount = $questionCount;
        $this->domains = $domains;
    }

    public static function idFor(string $trackId, string $label): string
    {
        return $trackId.'@'.$label;
    }

    /**
     * Re-import of the same official version: takes the new definition but keeps the objective -> chunk
     * mappings already computed for objectives that still exist.
     */
    public function redefineFrom(self $fresh): void
    {
        if ($fresh->id !== $this->id) {
            throw new InvalidBlueprint('Only the same blueprint version can be redefined.');
        }

        $mapped = [];
        foreach ($this->objectives() as $objective) {
            $mapped[$objective->id] = $objective->chunkIds;
        }

        $this->durationMinutes = $fresh->durationMinutes;
        $this->passThresholdPercent = $fresh->passThresholdPercent;
        $this->questionCount = $fresh->questionCount;
        $this->domains = array_map(
            static fn (ExamDomain $domain): ExamDomain => new ExamDomain(
                $domain->id,
                $domain->name,
                $domain->weightPercent,
                array_map(
                    static fn (ExamObjective $objective): ExamObjective => $objective->withChunkIds($mapped[$objective->id] ?? $objective->chunkIds),
                    $domain->objectives,
                ),
            ),
            $fresh->domains,
        );
    }

    /**
     * Records the documentation chunks found for an objective (the "map" pipeline step).
     *
     * @param list<string> $chunkIds
     */
    public function mapObjective(string $objectiveId, array $chunkIds): void
    {
        $found = false;
        $this->domains = array_map(function (ExamDomain $domain) use ($objectiveId, $chunkIds, &$found): ExamDomain {
            $objectives = array_map(static function (ExamObjective $objective) use ($objectiveId, $chunkIds, &$found): ExamObjective {
                if ($objective->id !== $objectiveId) {
                    return $objective;
                }
                $found = true;

                return $objective->withChunkIds(array_values(array_unique($chunkIds)));
            }, $domain->objectives);

            return new ExamDomain($domain->id, $domain->name, $domain->weightPercent, $objectives);
        }, $this->domains);

        if (!$found) {
            throw NotFound::objective($this->id, $objectiveId);
        }
    }

    public function objective(string $objectiveId): ExamObjective
    {
        foreach ($this->domains as $domain) {
            foreach ($domain->objectives as $objective) {
                if ($objective->id === $objectiveId) {
                    return $objective;
                }
            }
        }

        throw NotFound::objective($this->id, $objectiveId);
    }

    public function domainOfObjective(string $objectiveId): ExamDomain
    {
        foreach ($this->domains as $domain) {
            foreach ($domain->objectives as $objective) {
                if ($objective->id === $objectiveId) {
                    return $domain;
                }
            }
        }

        throw NotFound::objective($this->id, $objectiveId);
    }

    /** @return list<ExamObjective> */
    public function objectives(): array
    {
        $objectives = [];
        foreach ($this->domains as $domain) {
            array_push($objectives, ...$domain->objectives);
        }

        return $objectives;
    }

    /** @return list<ConceptNode> */
    public function concepts(): array
    {
        $concepts = [];
        foreach ($this->objectives() as $objective) {
            array_push($concepts, ...$objective->concepts);
        }

        return $concepts;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function trackId(): string
    {
        return $this->trackId;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function durationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function passThresholdPercent(): float
    {
        return $this->passThresholdPercent;
    }

    public function questionCount(): int
    {
        return $this->questionCount;
    }

    /** @return list<ExamDomain> */
    public function domains(): array
    {
        return $this->domains;
    }

    /** @param list<ExamDomain> $domains */
    private static function assertConsistent(array $domains): void
    {
        if ([] === $domains) {
            throw new InvalidBlueprint('A blueprint needs at least one domain.');
        }

        $total = array_sum(array_map(static fn (ExamDomain $domain): float => $domain->weightPercent, $domains));
        if (abs($total - 100.0) > 0.01) {
            throw new InvalidBlueprint(sprintf('Domain weights must add up to 100%%, got %s%%.', rtrim(rtrim(number_format($total, 2, '.', ''), '0'), '.')));
        }

        $domainIds = $objectiveIds = $prerequisites = [];
        foreach ($domains as $domain) {
            self::assertUnique($domainIds, $domain->id, 'domain');
            foreach ($domain->objectives as $objective) {
                self::assertUnique($objectiveIds, $objective->id, 'objective');
                foreach ($objective->concepts as $concept) {
                    if (isset($prerequisites[$concept->id])) {
                        throw new InvalidBlueprint(sprintf('Duplicate concept id "%s".', $concept->id));
                    }
                    $prerequisites[$concept->id] = $concept->prerequisiteIds;
                }
            }
        }

        foreach ($prerequisites as $conceptId => $required) {
            foreach ($required as $prerequisiteId) {
                if (!isset($prerequisites[$prerequisiteId])) {
                    throw new InvalidBlueprint(sprintf('Concept "%s" has unknown prerequisite "%s".', $conceptId, $prerequisiteId));
                }
            }
        }
        self::assertAcyclic($prerequisites);
    }

    /** @param array<string, true> $seen */
    private static function assertUnique(array &$seen, string $id, string $kind): void
    {
        if (isset($seen[$id])) {
            throw new InvalidBlueprint(sprintf('Duplicate %s id "%s".', $kind, $id));
        }
        $seen[$id] = true;
    }

    /** @param array<string, list<string>> $prerequisites Kahn's algorithm */
    private static function assertAcyclic(array $prerequisites): void
    {
        $remaining = $prerequisites;
        while ([] !== $remaining) {
            $ready = array_keys(array_filter($remaining, static fn (array $required): bool => [] === array_intersect($required, array_keys($remaining))));
            if ([] === $ready) {
                throw new InvalidBlueprint(sprintf('Concept prerequisites contain a cycle (%s).', implode(', ', array_keys($remaining))));
            }
            foreach ($ready as $id) {
                unset($remaining[$id]);
            }
        }
    }
}
