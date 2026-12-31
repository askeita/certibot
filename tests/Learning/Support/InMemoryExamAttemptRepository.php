<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Domain\Exception\ExamAttemptNotFound;
use App\Learning\Domain\ExamAttempt;
use App\Learning\Domain\Repository\ExamAttemptRepository;

final class InMemoryExamAttemptRepository implements ExamAttemptRepository
{
    /** @var array<string, ExamAttempt> */
    public array $items = [];

    public function get(string $id): ExamAttempt
    {
        return $this->items[$id] ?? throw new ExamAttemptNotFound($id);
    }

    public function save(ExamAttempt $attempt): void
    {
        $this->items[$attempt->id()] = $attempt;
    }
}
