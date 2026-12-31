<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence\Type;

use App\Content\Domain\Critique;

final class CritiqueType extends ValueObjectType
{
    public const string NAME = 'content_critique';

    protected function toStorage(mixed $value): array
    {
        return $value instanceof Critique ? $value->toArray() : throw new \InvalidArgumentException('Expected a Critique.');
    }

    protected function fromStorage(array $data): object
    {
        return Critique::fromArray($data);
    }

    protected function isList(): bool
    {
        return false;
    }
}
