<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Repository;

use App\Ingestion\Domain\DocChunk;

interface DocChunkRepository
{
    /** @return array<string, string> chunk id => content_hash for every stored chunk of the source */
    public function contentHashesBySource(string $sourceSlug): array;

    /** @param list<DocChunk> $chunks upsert by id */
    public function saveBatch(array $chunks): void;

    /** @param list<string> $ids */
    public function removeByIds(string $sourceSlug, array $ids): void;
}
