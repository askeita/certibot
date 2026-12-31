<?php

declare(strict_types=1);

namespace App\Content\Domain\Exception;

final class NotFound extends ContentException
{
    public static function question(string $id): self
    {
        return new self(sprintf('Question "%s" not found.', $id));
    }

    public static function blueprint(string $id): self
    {
        return new self(sprintf('Blueprint version "%s" not found.', $id));
    }

    public static function objective(string $blueprintId, string $objectiveId): self
    {
        return new self(sprintf('Objective "%s" not found in blueprint "%s".', $objectiveId, $blueprintId));
    }
}
