<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence\Type;

use App\Content\Domain\QuestionVersion;

final class QuestionVersionsType extends ValueObjectType
{
    public const string NAME = 'content_question_versions';

    protected function toStorage(mixed $value): array
    {
        return $value instanceof QuestionVersion ? $value->toArray() : throw new \InvalidArgumentException('Expected a QuestionVersion.');
    }

    protected function fromStorage(array $data): object
    {
        return QuestionVersion::fromArray($data);
    }

    protected function isList(): bool
    {
        return true;
    }
}
