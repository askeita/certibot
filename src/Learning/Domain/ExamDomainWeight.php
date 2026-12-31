<?php

declare(strict_types=1);

namespace App\Learning\Domain;

final readonly class ExamDomainWeight
{
    public function __construct(
        public string $domainId,
        public string $name,
        public float $weightPercent,
    ) {
    }
}
