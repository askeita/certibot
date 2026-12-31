<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Domain\IdGenerator;

final class SequentialIdGenerator implements IdGenerator
{
    private int $counter = 0;

    public function generate(): string
    {
        return 'id-'.++$this->counter;
    }
}
