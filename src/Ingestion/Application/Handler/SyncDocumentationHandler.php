<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Handler;

use App\Ingestion\Application\Command\SyncDocumentation;
use App\Ingestion\Application\Command\SyncReport;
use App\Ingestion\Application\Port\DocSourceCatalog;
use App\Ingestion\Application\Port\DocumentationSourcePort;
use App\Ingestion\Domain\Chunking\DocumentChunker;
use App\Ingestion\Domain\ChunkChange;
use App\Ingestion\Domain\ChunkDiffTracker;
use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\Exception\EmptySnapshot;
use App\Ingestion\Domain\Exception\SourceDisabled;
use App\Ingestion\Domain\Repository\DocChunkRepository;
use App\Shared\Application\MessageBus;
use App\Shared\Domain\Clock;
use App\Shared\Domain\Event\DocChunksChanged;

/**
 * Syncs one upstream repo: fetch → chunk → diff by content_hash → persist → announce.
 *
 * Staleness events are published BEFORE the corresponding writes (at-least-once). If the process dies
 * in between, the next sync still sees the old hash, re-detects the change and re-publishes; the
 * consumer is idempotent. Publishing after the write could lose a change forever.
 */
final class SyncDocumentationHandler
{
    private const int BATCH_SIZE = 500;

    /** @param iterable<DocumentChunker> $chunkers */
    public function __construct(
        private readonly DocSourceCatalog $catalog,
        private readonly DocumentationSourcePort $sourcePort,
        private readonly iterable $chunkers,
        private readonly DocChunkRepository $chunks,
        private readonly MessageBus $bus,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(SyncDocumentation $command): SyncReport
    {
        $source = $this->catalog->get($command->sourceSlug);
        if (!$source->enabled) {
            throw new SourceDisabled(sprintf('Source "%s" is disabled: %s', $source->slug, $source->notes));
        }
        $source->license->assertIngestable();

        $chunker = $this->chunkerFor($source);
        $snapshot = $this->sourcePort->fetch($source);
        $syncedAt = $this->clock->now();
        $tracker = new ChunkDiffTracker($this->chunks->contentHashesBySource($source->slug));

        $files = $added = $changed = $unchanged = 0;
        /** @var list<DocChunk> $batch */
        $batch = [];
        /** @var list<string> $batchChangedIds */
        $batchChangedIds = [];

        $flush = function () use (&$batch, &$batchChangedIds, $source, $snapshot, $syncedAt): void {
            if ([] === $batch) {
                return;
            }
            if ([] !== $batchChangedIds) {
                $this->bus->dispatch(new DocChunksChanged($source->slug, $snapshot->commitSha, $batchChangedIds, [], $syncedAt));
            }
            $this->chunks->saveBatch($batch);
            $batch = [];
            $batchChangedIds = [];
        };

        foreach ($snapshot->documents as $document) {
            ++$files;
            foreach ($chunker->chunk($document, $source, $snapshot->commitSha, $syncedAt) as $chunk) {
                switch ($tracker->observe($chunk)) {
                    case ChunkChange::Added:
                        ++$added;
                        $batch[] = $chunk;
                        break;
                    case ChunkChange::Changed:
                        ++$changed;
                        $batch[] = $chunk;
                        $batchChangedIds[] = $chunk->id();
                        break;
                    case ChunkChange::Unchanged:
                        ++$unchanged;
                        break;
                }

                if (count($batch) >= self::BATCH_SIZE) {
                    $flush();
                }
            }
        }

        if (0 === $added + $changed + $unchanged) {
            throw new EmptySnapshot(sprintf('Source "%s" produced no chunks at %s; refusing to treat that as a full deletion.', $source->slug, $snapshot->commitSha));
        }
        $flush();

        $removedIds = $tracker->removedIds();
        if ([] !== $removedIds) {
            $this->bus->dispatch(new DocChunksChanged($source->slug, $snapshot->commitSha, [], $removedIds, $syncedAt));
            $this->chunks->removeByIds($source->slug, $removedIds);
        }

        return new SyncReport($source->slug, $snapshot->commitSha, $files, $added, $changed, $unchanged, count($removedIds));
    }

    private function chunkerFor(DocSourceDefinition $source): DocumentChunker
    {
        foreach ($this->chunkers as $chunker) {
            if ($chunker->supports($source->format)) {
                return $chunker;
            }
        }

        throw new SourceDisabled(sprintf('No chunker available for format "%s".', $source->format->value));
    }
}
