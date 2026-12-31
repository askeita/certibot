<?php

declare(strict_types=1);

namespace App\Learning\Application\Query;

final readonly class GetNextLearnItem
{
    public function __construct(
        public string $userId,
        public string $trackId,
    ) {
    }
}
