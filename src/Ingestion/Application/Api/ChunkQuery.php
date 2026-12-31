<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Api;

/** Public API of the Ingestion context (retrieval for question generation). */
interface ChunkQuery
{
    /**
     * @param list<string> $ids
     *
     * @return list<ChunkView>
     */
    public function findByIds(array $ids): array;

    /**
     * Full-text (BM25-style) retrieval; a vector adapter can implement the same contract later.
     *
     * @return list<ChunkView> best match first
     */
    public function search(string $query, ?string $sourceSlug = null, int $limit = 5): array;
}
