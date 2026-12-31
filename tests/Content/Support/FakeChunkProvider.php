<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Application\Port\SourceChunk;
use App\Content\Application\Port\SourceChunkProvider;

final class FakeChunkProvider implements SourceChunkProvider
{
    /** @param array<string, SourceChunk> $chunks */
    public function __construct(public array $chunks = [])
    {
    }

    public static function with(SourceChunk ...$chunks): self
    {
        $indexed = [];
        foreach ($chunks as $chunk) {
            $indexed[$chunk->id] = $chunk;
        }

        return new self($indexed);
    }

    public function search(array $terms, array $sourceSlugs, int $limit): array
    {
        return array_slice(array_values($this->chunks), 0, $limit);
    }

    public function findByIds(array $ids): array
    {
        return array_values(array_filter(array_map(fn (string $id): ?SourceChunk => $this->chunks[$id] ?? null, $ids)));
    }
}
