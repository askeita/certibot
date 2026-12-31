<?php

declare(strict_types=1);

namespace App\Content\Application\Message;

/** Stage 0: fans out one `MapObjectiveToChunks` per objective that still lacks questions. */
final readonly class StartGenerationPipeline
{
    public function __construct(
        public string $blueprintVersionId,
        public int $questionsPerObjective = 3,
        public ?string $objectiveId = null,
    ) {
    }
}
