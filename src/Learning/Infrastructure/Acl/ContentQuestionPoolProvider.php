<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Acl;

use App\Content\Application\Api\PublishedQuestionReader;
use App\Learning\Application\Port\QuestionPoolProvider;
use App\Learning\Domain\ExamQuestionRef;

/** Exam pools are built from PUBLISHED questions only, pinned to the version that was published. */
final class ContentQuestionPoolProvider implements QuestionPoolProvider
{
    public function __construct(private readonly PublishedQuestionReader $questions)
    {
    }

    public function publishedByDomain(string $blueprintVersionId): array
    {
        $pools = [];
        foreach ($this->questions->publishedByBlueprint($blueprintVersionId) as $question) {
            $pools[$question->domainId][] = new ExamQuestionRef($question->questionId, $question->versionNumber, $question->domainId, $question->correctOptionKey);
        }

        return $pools;
    }
}
