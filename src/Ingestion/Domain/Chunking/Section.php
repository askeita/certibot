<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

/** One heading section of a parsed document. */
final readonly class Section
{
    /**
     * @param list<string> $headingPath breadcrumb including this section's own title
     * @param list<string> $codeLanguages
     */
    public function __construct(
        public string $title,
        public string $anchor,
        public array $headingPath,
        public string $body,
        public array $codeLanguages = [],
    ) {
    }
}
