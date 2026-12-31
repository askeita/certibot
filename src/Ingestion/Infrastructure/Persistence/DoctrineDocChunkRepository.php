<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Persistence;

use App\Ingestion\Application\Api\ChunkQuery;
use App\Ingestion\Application\Api\ChunkView;
use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\Repository\DocChunkRepository;
use Doctrine\ODM\MongoDB\DocumentManager;

final class DoctrineDocChunkRepository implements DocChunkRepository, ChunkQuery
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    public function contentHashesBySource(string $sourceSlug): array
    {
        $cursor = $this->documentManager->createQueryBuilder(DocChunk::class)
            ->hydrate(false)
            ->select('content_hash')
            ->field('sourceSlug')->equals($sourceSlug)
            ->getQuery()
            ->getIterator();

        $hashes = [];
        foreach ($cursor as $row) {
            $hashes[(string) $row['_id']] = (string) $row['content_hash'];
        }

        return $hashes;
    }

    public function saveBatch(array $chunks): void
    {
        if ([] === $chunks) {
            return;
        }

        // Upsert = replace: one bulk delete of the previous versions, then insert the new ones.
        $this->documentManager->getDocumentCollection(DocChunk::class)
            ->deleteMany(['_id' => ['$in' => array_map(static fn (DocChunk $c): string => $c->id(), $chunks)]]);

        foreach ($chunks as $chunk) {
            $this->documentManager->persist($chunk);
        }

        $this->documentManager->flush();
        $this->documentManager->clear();
    }

    public function removeByIds(string $sourceSlug, array $ids): void
    {
        foreach (array_chunk($ids, 1000) as $slice) {
            $this->documentManager->createQueryBuilder(DocChunk::class)
                ->remove()
                ->field('sourceSlug')->equals($sourceSlug)
                ->field('id')->in($slice)
                ->getQuery()
                ->execute();
        }
    }

    public function findByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $chunks = $this->documentManager->getRepository(DocChunk::class)->findBy(['id' => ['$in' => $ids]]);

        return array_values(array_map($this->toView(...), $chunks));
    }

    public function search(string $query, ?string $sourceSlug = null, int $limit = 5): array
    {
        $qb = $this->documentManager->createQueryBuilder(DocChunk::class)
            ->text($query)
            ->limit($limit)
            ->sortMeta('score', 'textScore');

        if (null !== $sourceSlug) {
            $qb->field('sourceSlug')->equals($sourceSlug);
        }

        /** @var list<DocChunk> $chunks */
        $chunks = array_values($qb->getQuery()->getIterator()->toArray());

        return array_map($this->toView(...), $chunks);
    }

    private function toView(DocChunk $chunk): ChunkView
    {
        return new ChunkView(
            $chunk->id(),
            $chunk->sourceSlug(),
            $chunk->title(),
            $chunk->content(),
            $chunk->contentHash(),
            $chunk->canonicalUrl(),
            $chunk->licenseSpdx(),
            $chunk->attribution(),
        );
    }
}
