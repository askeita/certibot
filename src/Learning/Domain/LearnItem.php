<?php

declare(strict_types=1);

namespace App\Learning\Domain;

final readonly class LearnItem
{
    public function __construct(
        public string $conceptId,
        public LearnItemKind $kind,
    ) {
    }
}
