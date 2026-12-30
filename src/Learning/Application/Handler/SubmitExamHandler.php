<?php

declare(strict_types=1);

namespace App\Learning\Application\Handler;

use App\Learning\Application\Command\SubmitExam;
use App\Learning\Application\Exception\AccessDenied;
use App\Learning\Domain\ExamAttempt;
use App\Learning\Domain\Repository\ExamAttemptRepository;
use App\Shared\Domain\Clock;

final class SubmitExamHandler
{
    public function __construct(
        private readonly ExamAttemptRepository $attempts,
        private readonly Clock $clock,
    ) {
    }

    public function __invoke(SubmitExam $command): ExamAttempt
    {
        $attempt = $this->attempts->get($command->attemptId);
        if ($attempt->userId() !== $command->userId) {
            throw new AccessDenied('This exam attempt belongs to another user.');
        }

        $attempt->submit($this->clock->now());
        $this->attempts->save($attempt);

        return $attempt;
    }
}
