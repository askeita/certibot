<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence\Type;

use Doctrine\ODM\MongoDB\Types\ClosureToPHP;
use Doctrine\ODM\MongoDB\Types\Type;

/**
 * Stores Domain value objects as BSON sub-documents without mapping them as embedded documents.
 *
 * Domain classes stay pure PHP (no Doctrine collections): value objects expose toArray()/fromArray()
 * and these types are the only place that knows the storage shape.
 */
abstract class ValueObjectType extends Type
{
    use ClosureToPHP;

    /** @return array<string, mixed> */
    abstract protected function toStorage(mixed $value): array;

    /** @param array<string, mixed> $data */
    abstract protected function fromStorage(array $data): object;

    abstract protected function isList(): bool;

    public function convertToPHPValue($value): mixed
    {
        if ($this->isList()) {
            return null === $value
                ? []
                : array_map(fn (mixed $item): object => $this->fromStorage((array) $item), array_values((array) $value));
        }

        return null === $value ? null : $this->fromStorage((array) $value);
    }

    public function convertToDatabaseValue($value): mixed
    {
        if (null === $value) {
            return null;
        }

        return $this->isList()
            ? array_map($this->toStorage(...), array_values((array) $value))
            : $this->toStorage($value);
    }
}
