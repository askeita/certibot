<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Message\GenerateQuestionDrafts;
use App\Content\Application\Message\MapObjectiveToChunks;
use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\Repository\BlueprintRepository;
use App\Shared\Application\MessageBus;

final class MapObjectiveToChunksHandler
{
    public function __construct(
        private readonly BlueprintRepository $blueprints,
        private readonly ObjectiveMapper $mapper,
        private readonly MessageBus $bus,
    ) {
    }

    public function __invoke(MapObjectiveToChunks $message): void
    {
        $blueprint = $this->blueprints->find($message->blueprintVersionId) ?? throw NotFound::blueprint($message->blueprintVersionId);
        $track = $this->blueprints->findTrack($blueprint->trackId()) ?? throw new NotFound(sprintf('Track "%s" not found.', $blueprint->trackId()));

        $this->mapper->map($blueprint, $track, $blueprint->objective($message->objectiveId));
        $this->blueprints->save($blueprint);

        $this->bus->dispatch(new GenerateQuestionDrafts($blueprint->id(), $message->objectiveId, $message->questionsToGenerate));
    }
}
