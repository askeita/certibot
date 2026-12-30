<?php

declare(strict_types=1);

namespace App\Content\Application\Message;

/** Regenerates a STALE question from the current documentation as a new immutable version. */
final readonly class ReviseStaleQuestion
{
    public function __construct(public string $questionId)
    {
    }
}
