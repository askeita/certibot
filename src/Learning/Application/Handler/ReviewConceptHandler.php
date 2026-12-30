<?php

declare(strict_types=1);

namespace App\Learning\Application\Handler;

use App\Learning\Application\Command\ReviewConcept;
use App\Learning\Domain\ConceptMastery;
use App\Learning\Domain\FsrsScheduler;
use App\Learning\Domain\Repository\ConceptMasteryRepository;
use App\Shared\Domain\Clock;
use App\Shared\Domain\IdGenerator;

final class ReviewConceptHandler
{
    public function __construct(
        private readonly ConceptMasteryRepository $masteries,
        private readonly FsrsScheduler $scheduler,
        private readonly Clock $clock,
        private readonly IdGenerator $ids,
    ) {
    }

    public function __invoke(ReviewConcept $command): ConceptMastery
    {
        $now = $this->clock->now();
        $mastery = $this->masteries->find($command->userId, $command->conceptId);

        if (null === $mastery) {
            $mastery = ConceptMastery::firstReview(
                $this->ids->generate(),
                $command->userId,
                $command->conceptId,
                $command->rating,
                $now,
                $this->scheduler,
            );
        } else {
            $mastery->review($command->rating, $now, $this->scheduler);
        }

        $this->masteries->save($mastery);

        return $mastery;
    }
}
