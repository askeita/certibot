<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Domain;

use App\Ingestion\Domain\ChunkChange;
use App\Ingestion\Domain\ChunkDiffTracker;
use App\Ingestion\Domain\DocChunk;
use PHPUnit\Framework\TestCase;

final class ChunkDiffTrackerTest extends TestCase
{
    public function testClassifiesAddedChangedUnchangedAndReportsRemovedIds(): void
    {
        $tracker = new ChunkDiffTracker(['same' => 'h1', 'edited' => 'h2', 'gone' => 'h3']);

        self::assertSame(ChunkChange::Unchanged, $tracker->observe($this->chunk('same', 'h1')));
        self::assertSame(ChunkChange::Changed, $tracker->observe($this->chunk('edited', 'new-hash')));
        self::assertSame(ChunkChange::Added, $tracker->observe($this->chunk('fresh', 'h9')));
        self::assertSame(['gone'], $tracker->removedIds());
    }

    private function chunk(string $id, string $hash): DocChunk
    {
        return new DocChunk($id, 's', 'r', 'sha', 'f.md', 'a', [], 't', 'c', $hash, 'u', 'MIT', 'attr', [], new \DateTimeImmutable());
    }
}
