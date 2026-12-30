<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Message\CritiqueQuestionDraft;
use App\Content\Application\Message\ReviseStaleQuestion;
use App\Content\Domain\Exception\ContentException;
use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Repository\BlueprintRepository;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Application\MessageBus;

/** Closes the staleness loop: STALE -> new immutable version from the current docs -> DRAFT -> critique. */
final class ReviseStaleQuestionHandler
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly BlueprintRepository $blueprints,
        private readonly ObjectiveMapper $mapper,
        private readonly QuestionDrafter $drafter,
        private readonly MessageBus $bus,
    ) {
    }

    public function __invoke(ReviseStaleQuestion $message): void
    {
        $question = $this->questions->find($message->questionId) ?? throw NotFound::question($message->questionId);
        if (QuestionStatus::Stale !== $question->status()) {
            return;
        }

        $blueprint = $this->blueprints->find($question->blueprintVersionId()) ?? throw NotFound::blueprint($question->blueprintVersionId());
        $track = $this->blueprints->findTrack($question->trackId()) ?? throw new NotFound(sprintf('Track "%s" not found.', $question->trackId()));
        $objective = $blueprint->objective($question->objectiveId());

        // The previous mapping may point to chunks that changed or disappeared: map again.
        $chunks = $this->mapper->map($blueprint, $track, $objective);
        $this->blueprints->save($blueprint);

        $number = $question->currentVersion()->number + 1;
        $draft = $this->drafter->draft($track, $objective, $chunks, 1, $number)[0] ?? throw new ContentException('The generator produced no valid replacement question.');

        $question->revise($draft['version']);
        $this->questions->save($question);
        $this->bus->dispatch(new CritiqueQuestionDraft($question->id(), $number));
    }
}
