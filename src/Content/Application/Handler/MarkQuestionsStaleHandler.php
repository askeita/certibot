<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Domain\Clock;
use App\Shared\Domain\Event\DocChunksChanged;

/**
 * Git-diff staleness detection: Ingestion announces which chunks changed (content_hash differs) or vanished,
 * and every question citing them leaves the publishable set. Idempotent, safe for at-least-once delivery.
 */
final class MarkQuestionsStaleHandler
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly Clock $clock,
    ) {
    }

    /** @return int number of questions flagged */
    public function __invoke(DocChunksChanged $event): int
    {
        $affected = $event->affectedChunkIds();
        if ([] === $affected) {
            return 0;
        }

        $reason = sprintf('Documentation "%s" changed upstream (commit %s).', $event->sourceSlug, substr($event->commitSha, 0, 12));
        $count = 0;
        foreach ($this->questions->findActiveCitingChunks($affected) as $question) {
            $question->markStale($reason, $this->clock->now());
            $this->questions->save($question);
            ++$count;
        }

        return $count;
    }
}
