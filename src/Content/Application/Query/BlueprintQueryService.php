<?php

declare(strict_types=1);

namespace App\Content\Application\Query;

use App\Content\Application\Api\BlueprintReader;
use App\Content\Application\Api\BlueprintView;
use App\Content\Application\Api\ConceptView;
use App\Content\Application\Api\DomainView;
use App\Content\Domain\ConceptNode;
use App\Content\Domain\ExamDomain;
use App\Content\Domain\Repository\BlueprintRepository;

final class BlueprintQueryService implements BlueprintReader
{
    public function __construct(private readonly BlueprintRepository $blueprints)
    {
    }

    public function latestForTrack(string $trackId): ?BlueprintView
    {
        $blueprint = $this->blueprints->findLatestForTrack($trackId);
        if (null === $blueprint) {
            return null;
        }

        return new BlueprintView(
            $blueprint->trackId(),
            $blueprint->id(),
            $blueprint->label(),
            $blueprint->durationMinutes(),
            $blueprint->passThresholdPercent(),
            $blueprint->questionCount(),
            array_map(static fn (ExamDomain $domain): DomainView => new DomainView($domain->id, $domain->name, $domain->weightPercent), $blueprint->domains()),
            array_map(static fn (ConceptNode $concept): ConceptView => new ConceptView($concept->id, $concept->name, $concept->prerequisiteIds), $blueprint->concepts()),
        );
    }
}
