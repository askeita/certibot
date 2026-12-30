<?php

declare(strict_types=1);

namespace App\Learning\Domain\Repository;

use App\Learning\Domain\Exception\ExamAttemptNotFound;
use App\Learning\Domain\ExamAttempt;

interface ExamAttemptRepository
{
    /** @throws ExamAttemptNotFound */
    public function get(string $id): ExamAttempt;

    public function save(ExamAttempt $attempt): void;
}
