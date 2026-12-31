<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Command\ImportBlueprint;
use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\CertificationTrack;
use App\Content\Domain\ConceptNode;
use App\Content\Domain\ExamDomain;
use App\Content\Domain\ExamObjective;
use App\Content\Domain\Repository\BlueprintRepository;

/**
 * Idempotent upsert of a track and one official blueprint version from a decoded definition.
 * Missing or malformed fields fall back to empty values, which the domain invariants then reject.
 */
final class ImportBlueprintHandler
{
    public function __construct(private readonly BlueprintRepository $blueprints)
    {
    }

    public function __invoke(ImportBlueprint $command): BlueprintVersion
    {
        $data = $command->data;
        $trackData = $this->map($data['track'] ?? null);

        $track = new CertificationTrack(
            $this->string($trackData['code'] ?? null),
            $this->string($trackData['name'] ?? null),
            $this->strings($trackData['sources'] ?? null),
        );
        $blueprint = new BlueprintVersion(
            $track->id(),
            $this->string($data['version'] ?? null),
            (int) ($data['durationMinutes'] ?? 0),
            (float) ($data['passThresholdPercent'] ?? 0),
            (int) ($data['questionCount'] ?? 0),
            array_map($this->domain(...), $this->maps($data['domains'] ?? null)),
        );

        $existingTrack = $this->blueprints->findTrack($track->id());
        if (null !== $existingTrack) {
            $existingTrack->update($track->name(), $track->sourceSlugs());
            $track = $existingTrack;
        }

        // Re-importing keeps the objective -> chunk mappings already computed.
        $existing = $this->blueprints->find($blueprint->id());
        if (null !== $existing) {
            $existing->redefineFrom($blueprint);
            $blueprint = $existing;
        }

        $this->blueprints->saveTrack($track);
        $this->blueprints->save($blueprint);

        return $blueprint;
    }

    /** @param array<mixed> $domain */
    private function domain(array $domain): ExamDomain
    {
        return new ExamDomain(
            $this->string($domain['id'] ?? null),
            $this->string($domain['name'] ?? null),
            (float) ($domain['weightPercent'] ?? 0),
            array_map($this->objective(...), $this->maps($domain['objectives'] ?? null)),
        );
    }

    /** @param array<mixed> $objective */
    private function objective(array $objective): ExamObjective
    {
        $concepts = [];
        foreach ((array) ($objective['concepts'] ?? []) as $concept) {
            // A bare string is shorthand for a concept without prerequisites.
            $concepts[] = is_array($concept)
                ? new ConceptNode($this->string($concept['id'] ?? null), $this->string($concept['name'] ?? $concept['id'] ?? null), $this->strings($concept['prerequisites'] ?? null))
                : new ConceptNode($this->string($concept), $this->string($concept));
        }

        return new ExamObjective(
            $this->string($objective['id'] ?? null),
            $this->string($objective['title'] ?? null),
            $concepts,
            $this->strings($objective['searchTerms'] ?? null),
        );
    }

    private function string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** @return list<string> */
    private function strings(mixed $value): array
    {
        return array_values(array_map($this->string(...), is_array($value) ? $value : []));
    }

    /** @return array<mixed> */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** @return list<array<mixed>> */
    private function maps(mixed $value): array
    {
        return array_values(array_map($this->map(...), is_array($value) ? $value : []));
    }
}
