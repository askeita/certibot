<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

use App\Content\Domain\AnswerOption;
use App\Content\Domain\BloomLevel;

/** Raw, still unvalidated LLM output for one question. */
final readonly class GeneratedQuestion
{
    /**
     * @param list<AnswerOption> $options
     * @param list<string>       $citedChunkIds
     */
    public function __construct(
        public string $conceptId,
        public string $stem,
        public array $options,
        public BloomLevel $bloomLevel,
        public array $citedChunkIds,
        public string $model,
    ) {
    }
}
