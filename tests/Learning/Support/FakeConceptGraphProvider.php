<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Application\Port\ConceptGraphProvider;
use App\Learning\Domain\ConceptGraph;

final class FakeConceptGraphProvider implements ConceptGraphProvider
{
    public function __construct(public ConceptGraph $graph)
    {
    }

    public function forTrack(string $trackId): ConceptGraph
    {
        return $this->graph;
    }
}
