<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

use App\Content\Domain\QuestionVersion;

/** Port: independent second LLM pass (ambiguity, outdated syntax, claims unsupported by the cited chunks). */
interface QuestionCriticPort
{
    /**
     * @param list<SourceChunk> $citedChunks
     *
     * @throws \RuntimeException when the provider fails
     */
    public function critique(QuestionVersion $version, array $citedChunks): CritiqueVerdict;
}
