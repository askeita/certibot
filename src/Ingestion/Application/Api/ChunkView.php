<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Api;

/** Read model of a documentation chunk exposed to other bounded contexts. */
final readonly class ChunkView
{
    public function __construct(
        public string $id,
        public string $sourceSlug,
        public string $title,
        public string $content,
        public string $contentHash,
        public string $canonicalUrl,
        public string $licenseSpdx,
        public string $attribution,
    ) {
    }
}
