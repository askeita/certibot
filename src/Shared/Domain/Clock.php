<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Port: time source, so business rules stay deterministic in tests. */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
