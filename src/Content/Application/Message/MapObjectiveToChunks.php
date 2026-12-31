<?php

declare(strict_types=1);

namespace App\Content\Application\Message;

/** Stage 1 (map): link an objective to the documentation chunks that cover it. */
final readonly class MapObjectiveToChunks
{
    public function __construct(
        public string $blueprintVersionId,
        public string $objectiveId,
        public int $questionsToGenerate,
    ) {
    }
}
