<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

use App\Content\Domain\ConceptNode;

final readonly class GenerationRequest
{
    /**
     * @param list<ConceptNode> $concepts the question must target one of these
     * @param list<SourceChunk> $chunks   the only material the question may rely on
     */
    public function __construct(
        public string $trackName,
        public string $objectiveTitle,
        public array $concepts,
        public array $chunks,
        public int $count,
    ) {
    }
}
