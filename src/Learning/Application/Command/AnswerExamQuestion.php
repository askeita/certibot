<?php

declare(strict_types=1);

namespace App\Learning\Application\Command;

final readonly class AnswerExamQuestion
{
    public function __construct(
        public string $userId,
        public string $attemptId,
        public string $questionId,
        public string $optionKey,
    ) {
    }
}
