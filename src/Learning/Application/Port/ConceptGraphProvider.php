<?php

declare(strict_types=1);

namespace App\Learning\Application\Port;

use App\Learning\Domain\ConceptGraph;

/** Port: the prerequisite graph of a track's concepts. */
interface ConceptGraphProvider
{
    public function forTrack(string $trackId): ConceptGraph;
}
