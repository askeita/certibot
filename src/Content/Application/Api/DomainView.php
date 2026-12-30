<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

final readonly class DomainView
{
    public function __construct(public string $id, public string $name, public float $weightPercent)
    {
    }
}
