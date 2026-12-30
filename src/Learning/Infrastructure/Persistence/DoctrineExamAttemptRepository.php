<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Persistence;

use App\Learning\Domain\Exception\ExamAttemptNotFound;
use App\Learning\Domain\ExamAttempt;
use App\Learning\Domain\Repository\ExamAttemptRepository;
use Doctrine\ODM\MongoDB\DocumentManager;

final class DoctrineExamAttemptRepository implements ExamAttemptRepository
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    public function get(string $id): ExamAttempt
    {
        return $this->documentManager->find(ExamAttempt::class, $id)
            ?? throw new ExamAttemptNotFound(sprintf('Exam attempt "%s" not found.', $id));
    }

    public function save(ExamAttempt $attempt): void
    {
        $this->documentManager->persist($attempt);
        $this->documentManager->flush();
    }
}
