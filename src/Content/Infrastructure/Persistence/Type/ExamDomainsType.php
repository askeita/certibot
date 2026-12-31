<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence\Type;

use App\Content\Domain\ExamDomain;

final class ExamDomainsType extends ValueObjectType
{
    public const string NAME = 'content_exam_domains';

    protected function toStorage(mixed $value): array
    {
        return $value instanceof ExamDomain ? $value->toArray() : throw new \InvalidArgumentException('Expected a ExamDomain.');
    }

    protected function fromStorage(array $data): object
    {
        return ExamDomain::fromArray($data);
    }

    protected function isList(): bool
    {
        return true;
    }
}
