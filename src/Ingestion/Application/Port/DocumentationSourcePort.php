<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Port;

use App\Ingestion\Domain\DocSourceDefinition;

/**
 * Driven port: gives access to the current state of an upstream documentation repository.
 * Adapters: shallow Git CLI today; a release-tag/tarball or GitHub API adapter would plug in here.
 */
interface DocumentationSourcePort
{
    public function fetch(DocSourceDefinition $source): DocumentationSnapshot;
}
