<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

/**
 * Integration event published by Ingestion after a sync that changed or removed documentation chunks.
 * It is the only contract Content needs to flag questions as STALE (no cross-context repository access).
 */
final readonly class DocChunksChanged
{
    /**
     * @param list<string> $changedChunkIds chunks whose content_hash differs from the previous sync
     * @param list<string> $removedChunkIds chunks that no longer exist upstream
     */
    public function __construct(
        public string $sourceSlug,
        public string $commitSha,
        public array $changedChunkIds,
        public array $removedChunkIds,
        public \DateTimeImmutable $occurredAt,
    ) {
    }

    /** @return list<string> */
    public function affectedChunkIds(): array
    {
        return array_values(array_unique([...$this->changedChunkIds, ...$this->removedChunkIds]));
    }
}
