<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Port: opaque unique identifier generation. */
interface IdGenerator
{
    public function generate(): string;
}
