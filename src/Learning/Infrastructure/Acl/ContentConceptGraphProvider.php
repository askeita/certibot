<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Acl;

use App\Content\Application\Api\BlueprintReader;
use App\Content\Application\Api\ConceptView;
use App\Learning\Application\Port\ConceptGraphProvider;
use App\Learning\Domain\ConceptGraph;
use App\Learning\Domain\ConceptNode;
use App\Learning\Domain\Exception\InvalidConceptGraph;

final class ContentConceptGraphProvider implements ConceptGraphProvider
{
    public function __construct(private readonly BlueprintReader $blueprints)
    {
    }

    public function forTrack(string $trackId): ConceptGraph
    {
        $view = $this->blueprints->latestForTrack($trackId)
            ?? throw new InvalidConceptGraph(sprintf('No concept graph exists for track "%s".', $trackId));

        return new ConceptGraph(array_map(
            static fn (ConceptView $c): ConceptNode => new ConceptNode($c->id, $c->name, $c->prerequisiteIds),
            $view->concepts,
        ));
    }
}
