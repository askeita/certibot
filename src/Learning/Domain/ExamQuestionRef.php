<?php

declare(strict_types=1);

namespace App\Learning\Domain;

/** A question pinned at a specific immutable version, with its correct answer snapshotted for scoring. */
final readonly class ExamQuestionRef
{
    public function __construct(
        public string $questionId,
        public int $versionNumber,
        public string $domainId,
        public string $correctOptionKey,
    ) {
    }
}
