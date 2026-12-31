<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Acl;

use App\Content\Application\Port\SourceChunk;
use App\Content\Application\Port\SourceChunkProvider;
use App\Ingestion\Application\Api\ChunkQuery;
use App\Ingestion\Application\Api\ChunkView;

/** Anti-corruption adapter: Content's retrieval port on top of Ingestion's public API (never its repository). */
final class IngestionSourceChunkProvider implements SourceChunkProvider
{
    public function __construct(private readonly ChunkQuery $chunks)
    {
    }

    public function search(array $terms, array $sourceSlugs, int $limit): array
    {
        $found = [];
        // Round-robin over terms so that every term contributes its best hit before any term's runners-up.
        $perTerm = [];
        foreach ($terms as $term) {
            foreach ($sourceSlugs as $slug) {
                $perTerm[] = $this->chunks->search($term, $slug, $limit);
            }
        }

        for ($rank = 0; $rank < $limit; ++$rank) {
            foreach ($perTerm as $hits) {
                if (isset($hits[$rank])) {
                    $found[$hits[$rank]->id] ??= $this->toChunk($hits[$rank]);
                }
                if (count($found) >= $limit) {
                    break 2;
                }
            }
        }

        return array_values($found);
    }

    public function findByIds(array $ids): array
    {
        return array_map($this->toChunk(...), $this->chunks->findByIds($ids));
    }

    private function toChunk(ChunkView $view): SourceChunk
    {
        return new SourceChunk($view->id, $view->title, $view->content, $view->contentHash, $view->canonicalUrl, $view->attribution);
    }
}
