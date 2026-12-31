<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Port;

use App\Ingestion\Domain\RawDocument;

final readonly class DocumentationSnapshot
{
    /** @param iterable<RawDocument> $documents lazily read so very large repositories stay memory-safe */
    public function __construct(
        public string $commitSha,
        public iterable $documents,
    ) {
    }
}
