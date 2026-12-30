<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Port\SourceChunk;
use App\Content\Application\Port\SourceChunkProvider;
use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\CertificationTrack;
use App\Content\Domain\Exception\ContentException;
use App\Content\Domain\ExamObjective;

/** Pipeline step 1 (map): retrieves the chunks covering an objective and records them on the blueprint. */
final class ObjectiveMapper
{
    private const int MAX_CHUNKS = 8;

    public function __construct(private readonly SourceChunkProvider $chunks)
    {
    }

    /**
     * Mutates the blueprint (caller persists it).
     *
     * @return list<SourceChunk>
     */
    public function map(BlueprintVersion $blueprint, CertificationTrack $track, ExamObjective $objective): array
    {
        $found = $this->chunks->search($objective->retrievalTerms(), $track->sourceSlugs(), self::MAX_CHUNKS);
        if ([] === $found) {
            throw new ContentException(sprintf('No documentation matches objective "%s"; sync its sources first (ingestion:sync).', $objective->id));
        }

        $blueprint->mapObjective($objective->id, array_map(static fn (SourceChunk $chunk): string => $chunk->id, $found));

        return $found;
    }
}
