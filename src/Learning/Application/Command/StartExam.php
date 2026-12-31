<?php

declare(strict_types=1);

namespace App\Learning\Application\Command;

final readonly class StartExam
{
    public function __construct(
        public string $userId,
        public string $trackId,
    ) {
    }
}
