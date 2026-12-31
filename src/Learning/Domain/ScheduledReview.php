<?php

declare(strict_types=1);

namespace App\Learning\Domain;

final readonly class ScheduledReview
{
    public function __construct(
        public MemoryState $state,
        public int $intervalDays,
    ) {
    }
}
