<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Command;

final readonly class SyncReport
{
    public function __construct(
        public string $sourceSlug,
        public string $commitSha,
        public int $files,
        public int $added,
        public int $changed,
        public int $unchanged,
        public int $removed,
    ) {
    }
}
