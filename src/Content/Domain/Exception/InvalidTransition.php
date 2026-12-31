<?php

declare(strict_types=1);

namespace App\Content\Domain\Exception;

use App\Content\Domain\QuestionStatus;

final class InvalidTransition extends ContentException
{
    public static function between(QuestionStatus $from, QuestionStatus $to): self
    {
        return new self(sprintf('A question cannot go from %s to %s.', $from->value, $to->value));
    }
}
