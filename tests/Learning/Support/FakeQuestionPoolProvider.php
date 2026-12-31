<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Application\Port\QuestionPoolProvider;
use App\Learning\Domain\ExamQuestionRef;

final class FakeQuestionPoolProvider implements QuestionPoolProvider
{
    /** @param array<string, list<ExamQuestionRef>> $pool */
    public function __construct(public array $pool)
    {
    }

    public function publishedByDomain(string $blueprintVersionId): array
    {
        return $this->pool;
    }
}
