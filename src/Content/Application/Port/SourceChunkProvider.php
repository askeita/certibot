<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

/** Port: retrieval of documentation chunks (adapter: Ingestion's public API; vector/BM25 hybrid later). */
interface SourceChunkProvider
{
    /**
     * @param list<string> $terms
     * @param list<string> $sourceSlugs
     *
     * @return list<SourceChunk> best match first, no duplicates
     */
    public function search(array $terms, array $sourceSlugs, int $limit): array;

    /**
     * @param list<string> $ids
     *
     * @return list<SourceChunk>
     */
    public function findByIds(array $ids): array;
}
