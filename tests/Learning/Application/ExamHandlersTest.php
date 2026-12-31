<?php

declare(strict_types=1);

namespace App\Tests\Learning\Application;

use App\Learning\Application\Command\AnswerExamQuestion;
use App\Learning\Application\Command\StartExam;
use App\Learning\Application\Command\SubmitExam;
use App\Learning\Application\Exception\AccessDenied;
use App\Learning\Application\Handler\AnswerExamQuestionHandler;
use App\Learning\Application\Handler\StartExamHandler;
use App\Learning\Application\Handler\SubmitExamHandler;
use App\Learning\Domain\Exception\ExamAlreadySubmitted;
use App\Learning\Domain\Exception\ExamTimeExpired;
use App\Learning\Domain\ExamBlueprint;
use App\Learning\Domain\ExamDomainWeight;
use App\Learning\Domain\ExamQuestionRef;
use App\Learning\Domain\ExamSampler;
use App\Tests\Learning\Support\FakeExamBlueprintProvider;
use App\Tests\Learning\Support\FakeQuestionPoolProvider;
use App\Tests\Learning\Support\FakeTrackAccessChecker;
use App\Tests\Learning\Support\InMemoryExamAttemptRepository;
use App\Tests\Shared\FrozenClock;
use App\Tests\Shared\SequentialIdGenerator;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class ExamHandlersTest extends TestCase
{
    private FrozenClock $clock;
    private FakeTrackAccessChecker $access;
    private InMemoryExamAttemptRepository $attempts;
    private StartExamHandler $start;
    private AnswerExamQuestionHandler $answer;
    private SubmitExamHandler $submit;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock('2026-01-15 12:00:00');
        $this->access = new FakeTrackAccessChecker();
        $this->attempts = new InMemoryExamAttemptRepository();

        $blueprint = new ExamBlueprint('track', 'bp1', 30, 60.0, 4, [new ExamDomainWeight('d', 'D', 100.0)]);
        $pool = ['d' => array_map(
            static fn (int $i): ExamQuestionRef => new ExamQuestionRef("q$i", 1, 'd', 'A'),
            range(1, 6),
        )];

        $this->start = new StartExamHandler(
            $this->access,
            new FakeExamBlueprintProvider($blueprint),
            new FakeQuestionPoolProvider($pool),
            new ExamSampler(new Randomizer(new Mt19937(1))),
            $this->attempts,
            $this->clock,
            new SequentialIdGenerator(),
        );
        $this->answer = new AnswerExamQuestionHandler($this->attempts, $this->clock);
        $this->submit = new SubmitExamHandler($this->attempts, $this->clock);
    }

    public function testStartSamplesPersistsAndPinsTheBlueprintVersion(): void
    {
        $attempt = ($this->start)(new StartExam('u1', 'track'));

        self::assertSame('id-1', $attempt->id());
        self::assertCount(4, $attempt->questions());
        self::assertSame('bp1', $attempt->blueprintVersionId());
        self::assertEquals($this->clock->now()->modify('+30 minutes'), $attempt->deadlineAt());
        self::assertSame($attempt, $this->attempts->get('id-1'));
    }

    public function testStartIsDeniedWithoutTrackAccess(): void
    {
        $this->access->allowed = false;

        $this->expectException(AccessDenied::class);
        ($this->start)(new StartExam('u1', 'track'));
    }

    public function testFullExamFlowPassesAndCannotBeSubmittedTwice(): void
    {
        $attempt = ($this->start)(new StartExam('u1', 'track'));
        foreach (\array_slice($attempt->questions(), 0, 3) as $question) {
            ($this->answer)(new AnswerExamQuestion('u1', $attempt->id(), $question->questionId, 'A'));
        }

        $this->clock->advance('+10 minutes');
        $submitted = ($this->submit)(new SubmitExam('u1', $attempt->id()));

        self::assertSame(75.0, $submitted->scorePercent());
        self::assertTrue($submitted->passed());

        $this->expectException(ExamAlreadySubmitted::class);
        ($this->submit)(new SubmitExam('u1', $attempt->id()));
    }

    public function testAnswerAfterDeadlineIsRejectedButAutoSubmitStillScores(): void
    {
        $attempt = ($this->start)(new StartExam('u1', 'track'));
        $questionId = $attempt->questions()[0]->questionId;
        ($this->answer)(new AnswerExamQuestion('u1', $attempt->id(), $questionId, 'A'));

        $this->clock->advance('+31 minutes');
        try {
            ($this->answer)(new AnswerExamQuestion('u1', $attempt->id(), $questionId, 'B'));
            self::fail('Expected ExamTimeExpired.');
        } catch (ExamTimeExpired) {
        }

        $submitted = ($this->submit)(new SubmitExam('u1', $attempt->id()));
        self::assertSame(25.0, $submitted->scorePercent());
        self::assertFalse($submitted->passed());
    }

    public function testAnotherUserCannotAnswerOrSubmit(): void
    {
        $attempt = ($this->start)(new StartExam('u1', 'track'));

        $this->expectException(AccessDenied::class);
        ($this->submit)(new SubmitExam('intruder', $attempt->id()));
    }
}
