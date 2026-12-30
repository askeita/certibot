<?php

declare(strict_types=1);

namespace App\Learning\Domain;

final readonly class ConceptNode
{
    /** @param list<string> $prerequisiteIds */
    public function __construct(
        public string $id,
        public string $name,
        public array $prerequisiteIds = [],
    ) {
    }
}
