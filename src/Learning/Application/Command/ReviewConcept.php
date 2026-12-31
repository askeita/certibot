<?php

declare(strict_types=1);

namespace App\Learning\Application\Command;

use App\Learning\Domain\Rating;

final readonly class ReviewConcept
{
    public function __construct(
        public string $userId,
        public string $conceptId,
        public Rating $rating,
    ) {
    }
}
