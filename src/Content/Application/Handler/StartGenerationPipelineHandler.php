<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Message\MapObjectiveToChunks;
use App\Content\Application\Message\StartGenerationPipeline;
use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\Repository\BlueprintRepository;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Application\MessageBus;

final class StartGenerationPipelineHandler
{
    public function __construct(
        private readonly BlueprintRepository $blueprints,
        private readonly QuestionRepository $questions,
        private readonly MessageBus $bus,
    ) {
    }

    /** @return int number of objectives queued */
    public function __invoke(StartGenerationPipeline $message): int
    {
        $blueprint = $this->blueprints->find($message->blueprintVersionId) ?? throw NotFound::blueprint($message->blueprintVersionId);

        $queued = 0;
        foreach ($blueprint->objectives() as $objective) {
            if (null !== $message->objectiveId && $objective->id !== $message->objectiveId) {
                continue;
            }

            // Only top up objectives so that re-running the pipeline never duplicates questions.
            $missing = $message->questionsPerObjective - $this->questions->countForObjective($blueprint->id(), $objective->id);
            if ($missing > 0) {
                $this->bus->dispatch(new MapObjectiveToChunks($blueprint->id(), $objective->id, $missing));
                ++$queued;
            }
        }

        return $queued;
    }
}
