<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Message\CritiqueQuestionDraft;
use App\Content\Application\Port\QuestionCriticPort;
use App\Content\Application\Port\SourceChunkProvider;
use App\Content\Domain\Critique;
use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Domain\Clock;

final class CritiqueQuestionDraftHandler
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly SourceChunkProvider $chunks,
        private readonly QuestionCriticPort $critic,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(CritiqueQuestionDraft $message): void
    {
        $question = $this->questions->find($message->questionId) ?? throw NotFound::question($message->questionId);
        $version = $question->currentVersion();

        // Redelivered or outdated message (question already critiqued, staled or revised): nothing to do.
        if (QuestionStatus::Draft !== $question->status() || $version->number !== $message->versionNumber) {
            return;
        }

        $verdict = $this->critic->critique($version, $this->chunks->findByIds($question->citedChunkIds()));

        $question->recordCritique(new Critique($version->number, $verdict->passed, $verdict->issues, $verdict->model, $this->clock->now()));
        $this->questions->save($question);
    }
}
