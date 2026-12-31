<?php

declare(strict_types=1);

namespace App\Learning\Application\Handler;

use App\Learning\Application\Command\StartExam;
use App\Learning\Application\Exception\AccessDenied;
use App\Learning\Application\Port\ExamBlueprintProvider;
use App\Learning\Application\Port\QuestionPoolProvider;
use App\Learning\Application\Port\TrackAccessChecker;
use App\Learning\Domain\ExamAttempt;
use App\Learning\Domain\ExamSampler;
use App\Learning\Domain\Repository\ExamAttemptRepository;
use App\Shared\Domain\Clock;
use App\Shared\Domain\IdGenerator;

final class StartExamHandler
{
    public function __construct(
        private readonly TrackAccessChecker $access,
        private readonly ExamBlueprintProvider $blueprints,
        private readonly QuestionPoolProvider $pools,
        private readonly ExamSampler $sampler,
        private readonly ExamAttemptRepository $attempts,
        private readonly Clock $clock,
        private readonly IdGenerator $ids,
    ) {
    }

    public function __invoke(StartExam $command): ExamAttempt
    {
        $now = $this->clock->now();
        if (!$this->access->canAccess($command->userId, $command->trackId, $now)) {
            throw new AccessDenied(sprintf('No access to track "%s".', $command->trackId));
        }

        $blueprint = $this->blueprints->forTrack($command->trackId);
        $questions = $this->sampler->sample($blueprint, $this->pools->publishedByDomain($blueprint->blueprintVersionId));

        $attempt = ExamAttempt::start($this->ids->generate(), $command->userId, $blueprint, $questions, $now);
        $this->attempts->save($attempt);

        return $attempt;
    }
}
