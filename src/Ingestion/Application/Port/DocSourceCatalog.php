<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Port;

use App\Ingestion\Domain\DocSourceDefinition;

interface DocSourceCatalog
{
    /** @throws \App\Ingestion\Domain\Exception\UnknownDocSource */
    public function get(string $slug): DocSourceDefinition;

    /** @return array<string, DocSourceDefinition> keyed by slug */
    public function all(): array;
}
