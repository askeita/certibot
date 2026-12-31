<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

final readonly class ConceptView
{
    /** @param list<string> $prerequisiteIds */
    public function __construct(public string $id, public string $name, public array $prerequisiteIds)
    {
    }
}
