<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

/**
 * Git-diff staleness detection at chunk level: compares the incoming chunks of a sync against the
 * previously stored content hashes. Streaming-friendly (never holds chunk bodies), so huge
 * repositories such as azure-docs can be synced in constant memory.
 */
final class ChunkDiffTracker
{
    /** @var array<string, true> */
    private array $seen = [];

    /** @param array<string, string> $existingHashes chunk id => content_hash */
    public function __construct(private readonly array $existingHashes)
    {
    }

    public function observe(DocChunk $chunk): ChunkChange
    {
        $this->seen[$chunk->id()] = true;

        $previous = $this->existingHashes[$chunk->id()] ?? null;

        return match (true) {
            null === $previous => ChunkChange::Added,
            $previous !== $chunk->contentHash() => ChunkChange::Changed,
            default => ChunkChange::Unchanged,
        };
    }

    /** @return list<string> ids that existed before but were not observed in this sync */
    public function removedIds(): array
    {
        return array_values(array_map(
            strval(...),
            array_diff(array_keys($this->existingHashes), array_keys($this->seen)),
        ));
    }
}
