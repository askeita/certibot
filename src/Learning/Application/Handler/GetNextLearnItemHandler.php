<?php

declare(strict_types=1);

namespace App\Learning\Application\Handler;

use App\Learning\Application\Exception\AccessDenied;
use App\Learning\Application\Port\ConceptGraphProvider;
use App\Learning\Application\Port\TrackAccessChecker;
use App\Learning\Application\Query\GetNextLearnItem;
use App\Learning\Domain\LearnItem;
use App\Learning\Domain\LearnModePlanner;
use App\Learning\Domain\Repository\ConceptMasteryRepository;
use App\Shared\Domain\Clock;

final class GetNextLearnItemHandler
{
    public function __construct(
        private readonly TrackAccessChecker $access,
        private readonly ConceptGraphProvider $graphs,
        private readonly ConceptMasteryRepository $masteries,
        private readonly LearnModePlanner $planner,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(GetNextLearnItem $query): ?LearnItem
    {
        $now = $this->clock->now();
        if (!$this->access->canAccess($query->userId, $query->trackId, $now)) {
            throw new AccessDenied(sprintf('No access to track "%s".', $query->trackId));
        }

        $graph = $this->graphs->forTrack($query->trackId);
        $masteries = $this->masteries->findByUserAndConcepts($query->userId, $graph->conceptIds());

        return $this->planner->next($graph, $masteries, $now);
    }
}
