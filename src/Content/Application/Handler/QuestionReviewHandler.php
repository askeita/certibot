<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Domain\Exception\NotFound;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Domain\Clock;

/** Human gate of the lifecycle: approve, reject or publish an AI-verified question. */
final class QuestionReviewHandler
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly Clock $clock,
    ) {
    }

    public function approve(string $questionId, string $reviewer): void
    {
        $question = $this->questions->find($questionId) ?? throw NotFound::question($questionId);
        $question->approve($reviewer, $this->clock->now());
        $this->questions->save($question);
    }

    public function reject(string $questionId): void
    {
        $question = $this->questions->find($questionId) ?? throw NotFound::question($questionId);
        $question->reject($this->clock->now());
        $this->questions->save($question);
    }

    public function publish(string $questionId): void
    {
        $question = $this->questions->find($questionId) ?? throw NotFound::question($questionId);
        $question->publish($this->clock->now());
        $this->questions->save($question);
    }
}
