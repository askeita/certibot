<?php

declare(strict_types=1);

namespace App\Learning\Application\Port;

use App\Learning\Domain\ExamQuestionRef;

/** Port: candidate questions for an exam sampling. */
interface QuestionPoolProvider
{
    /**
     * Contract: ONLY questions in PUBLISHED status are ever returned (never draft, in review or retired), each pinned
     * at its current immutable version with its correct option key.
     *
     * @return array<string, list<ExamQuestionRef>> domainId => questions
     */
    public function publishedByDomain(string $blueprintVersionId): array;
}
