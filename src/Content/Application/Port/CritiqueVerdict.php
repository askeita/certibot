<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

final readonly class CritiqueVerdict
{
    /** @param list<string> $issues */
    public function __construct(public bool $passed, public array $issues, public string $model)
    {
    }
}
