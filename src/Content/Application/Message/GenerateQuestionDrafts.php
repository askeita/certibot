<?php

declare(strict_types=1);

namespace App\Content\Application\Message;

/** Stage 2 (generate): write original questions for an objective from its mapped chunks. */
final readonly class GenerateQuestionDrafts
{
    public function __construct(
        public string $blueprintVersionId,
        public string $objectiveId,
        public int $count,
    ) {
    }
}
