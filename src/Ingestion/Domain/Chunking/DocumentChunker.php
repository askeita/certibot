<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\RawDocument;

interface DocumentChunker
{
    public function supports(DocFormat $format): bool;

    /** @return list<DocChunk> */
    public function chunk(
        RawDocument $document,
        DocSourceDefinition $source,
        string $commitSha,
        \DateTimeImmutable $syncedAt,
    ): array;
}
