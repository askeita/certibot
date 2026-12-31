<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

/** Documentation chunk as Content sees it (anti-corruption copy of Ingestion's read model). */
final readonly class SourceChunk
{
    public function __construct(
        public string $id,
        public string $title,
        public string $content,
        public string $contentHash,
        public string $canonicalUrl,
        public string $attribution,
    ) {
    }
}
