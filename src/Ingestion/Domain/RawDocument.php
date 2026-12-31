<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

/** A documentation file as read from a checkout, before chunking. */
final readonly class RawDocument
{
    public function __construct(
        public string $path,
        public string $content,
    ) {
    }
}
