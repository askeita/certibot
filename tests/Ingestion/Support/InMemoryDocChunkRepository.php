<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Support;

use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\Repository\DocChunkRepository;

final class InMemoryDocChunkRepository implements DocChunkRepository
{
    /** @var array<string, DocChunk> */
    public array $chunks = [];

    public function contentHashesBySource(string $sourceSlug): array
    {
        $hashes = [];
        foreach ($this->chunks as $id => $chunk) {
            if ($chunk->sourceSlug() === $sourceSlug) {
                $hashes[$id] = $chunk->contentHash();
            }
        }

        return $hashes;
    }

    public function saveBatch(array $chunks): void
    {
        foreach ($chunks as $chunk) {
            $this->chunks[$chunk->id()] = $chunk;
        }
    }

    public function removeByIds(string $sourceSlug, array $ids): void
    {
        foreach ($ids as $id) {
            unset($this->chunks[$id]);
        }
    }
}
