<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

final readonly class ParsedDocument
{
    /**
     * @param array<string, mixed> $metadata
     * @param list<Section>        $sections
     */
    public function __construct(
        public array $metadata,
        public array $sections,
    ) {
    }
}
