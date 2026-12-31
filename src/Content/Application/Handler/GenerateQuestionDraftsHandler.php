<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Message\CritiqueQuestionDraft;
use App\Content\Application\Message\GenerateQuestionDrafts;
use App\Content\Application\Port\SourceChunkProvider;
use App\Content\Domain\Exception\ContentException;
use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\Question;
use App\Content\Domain\Repository\BlueprintRepository;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Application\MessageBus;
use App\Shared\Domain\IdGenerator;

final class GenerateQuestionDraftsHandler
{
    public function __construct(
        private readonly BlueprintRepository $blueprints,
        private readonly QuestionRepository $questions,
        private readonly SourceChunkProvider $chunks,
        private readonly QuestionDrafter $drafter,
        private readonly IdGenerator $ids,
        private readonly MessageBus $bus,
    ) {
    }

    public function __invoke(GenerateQuestionDrafts $message): void
    {
        $blueprint = $this->blueprints->find($message->blueprintVersionId) ?? throw NotFound::blueprint($message->blueprintVersionId);
        $track = $this->blueprints->findTrack($blueprint->trackId()) ?? throw new NotFound(sprintf('Track "%s" not found.', $blueprint->trackId()));
        $objective = $blueprint->objective($message->objectiveId);

        // Fresh read: the content hashes cited by the questions are those of the docs as they are right now.
        $chunks = $this->chunks->findByIds($objective->chunkIds);
        if ([] === $chunks) {
            throw new ContentException(sprintf('Objective "%s" has no mapped documentation.', $objective->id));
        }

        $domain = $blueprint->domainOfObjective($objective->id);
        foreach ($this->drafter->draft($track, $objective, $chunks, $message->count, 1) as $draft) {
            $question = Question::draft(
                $this->ids->generate(),
                $track->id(),
                $blueprint->id(),
                $domain->id,
                $objective->id,
                $draft['concept']->id,
                $draft['version'],
            );
            $this->questions->save($question);
            $this->bus->dispatch(new CritiqueQuestionDraft($question->id(), 1));
        }
    }
}
