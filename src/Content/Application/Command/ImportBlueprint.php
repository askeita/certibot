<?php

declare(strict_types=1);

namespace App\Content\Application\Command;

/** Imports one official exam blueprint (see docs/architecture.md for the file format). */
final readonly class ImportBlueprint
{
    /** @param array<mixed> $data decoded YAML/JSON document; validated by the domain, not by shape here */
    public function __construct(public array $data)
    {
    }
}
