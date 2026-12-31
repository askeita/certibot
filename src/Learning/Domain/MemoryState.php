<?php

declare(strict_types=1);

namespace App\Learning\Domain;

/** FSRS memory model of one card: stability in days, difficulty in 1..10. */
final readonly class MemoryState
{
    public function __construct(
        public float $stability,
        public float $difficulty,
    ) {
    }
}
