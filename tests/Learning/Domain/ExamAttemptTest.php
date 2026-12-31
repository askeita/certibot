<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\Exception\ExamAlreadySubmitted;
use App\Learning\Domain\Exception\ExamTimeExpired;
use App\Learning\Domain\Exception\UnknownExamQuestion;
use App\Learning\Domain\ExamAttempt;
use App\Learning\Domain\ExamBlueprint;
use App\Learning\Domain\ExamDomainWeight;
use App\Learning\Domain\ExamQuestionRef;
use PHPUnit\Framework\TestCase;

final class ExamAttemptTest extends TestCase
{
    private \DateTimeImmutable $t0;

    protected function setUp(): void
    {
        $this->t0 = new \DateTimeImmutable('2026-01-01 10:00:00');
    }

    /** @param list<ExamQuestionRef>|null $questions */
    private function start(float $threshold = 50.0, ?array $questions = null): ExamAttempt
    {
        $blueprint = new ExamBlueprint('track', 'bp1', 60, $threshold, 4, [
            new ExamDomainWeight('d1', 'D1', 50.0),
            new ExamDomainWeight('d2', 'D2', 50.0),
        ]);

        return ExamAttempt::start('att', 'u1', $blueprint, $questions ?? [
            new ExamQuestionRef('q1', 1, 'd1', 'A'),
            new ExamQuestionRef('q2', 3, 'd1', 'B'),
            new ExamQuestionRef('q3', 1, 'd2', 'C'),
            new ExamQuestionRef('q4', 2, 'd2', 'D'),
        ], $this->t0);
    }

    public function testDeadlineIsStartPlusDuration(): void
    {
        self::assertEquals($this->t0->modify('+60 minutes'), $this->start()->deadlineAt());
    }

    public function testAnswerIsAcceptedUpToTheDeadlineAndRejectedAfter(): void
    {
        $attempt = $this->start();

        $attempt->answer('q1', 'A', $this->t0->modify('+60 minutes'));
        self::assertSame(['q1' => 'A'], $attempt->answers());

        $this->expectException(ExamTimeExpired::class);
        $attempt->answer('q2', 'B', $this->t0->modify('+60 minutes +1 second'));
    }

    public function testUnknownQuestionIsRejected(): void
    {
        $this->expectException(UnknownExamQuestion::class);

        $this->start()->answer('nope', 'A', $this->t0);
    }

    public function testScoresOverallAndPerDomainTreatingUnansweredAsWrong(): void
    {
        $attempt = $this->start();
        $attempt->answer('q1', 'A', $this->t0);
        $attempt->answer('q2', 'X', $this->t0);
        $attempt->answer('q3', 'C', $this->t0);

        $attempt->submit($this->t0->modify('+10 minutes'));

        self::assertSame(50.0, $attempt->scorePercent());
        self::assertSame(['d1' => 50.0, 'd2' => 50.0], $attempt->domainScores());
        self::assertTrue($attempt->passed());
    }

    public function testPassRequiresReachingThreshold(): void
    {
        $attempt = $this->start(75.0);
        $attempt->answer('q1', 'A', $this->t0);
        $attempt->answer('q2', 'B', $this->t0);
        $attempt->answer('q3', 'C', $this->t0);

        $attempt->submit($this->t0);

        self::assertSame(75.0, $attempt->scorePercent());
        self::assertTrue($attempt->passed());

        $failing = $this->start(75.1);
        $failing->answer('q1', 'A', $this->t0);
        $failing->answer('q2', 'B', $this->t0);
        $failing->answer('q3', 'C', $this->t0);
        $failing->submit($this->t0);

        self::assertFalse($failing->passed());
    }

    public function testLateSubmitScoresOnlyAnswersGivenInTime(): void
    {
        $attempt = $this->start();
        $attempt->answer('q1', 'A', $this->t0->modify('+59 minutes'));
        try {
            $attempt->answer('q2', 'B', $this->t0->modify('+61 minutes'));
        } catch (ExamTimeExpired) {
        }

        $attempt->submit($this->t0->modify('+3 hours'));

        self::assertSame(25.0, $attempt->scorePercent());
        self::assertFalse($attempt->passed());
        self::assertTrue($attempt->isSubmitted());
    }

    public function testSecondSubmitAndLateAnswerAreRejected(): void
    {
        $attempt = $this->start();
        $attempt->submit($this->t0);

        try {
            $attempt->answer('q1', 'A', $this->t0);
            self::fail('Answer after submit must fail.');
        } catch (ExamAlreadySubmitted) {
        }

        $this->expectException(ExamAlreadySubmitted::class);
        $attempt->submit($this->t0);
    }

    public function testScoringUsesTheSnapshottedCorrectKey(): void
    {
        $question = new ExamQuestionRef('q1', 1, 'd1', 'A');
        $attempt = $this->start(50.0, [$question, new ExamQuestionRef('q2', 1, 'd2', 'B')]);

        // A later content edit (new version, other key) is irrelevant: the attempt keeps its own copy.
        $edited = new ExamQuestionRef('q1', 2, 'd1', 'C');
        $attempt->answer('q1', 'C', $this->t0);
        $attempt->submit($this->t0);

        self::assertSame('C', $edited->correctOptionKey);
        self::assertSame('A', $attempt->questions()[0]->correctOptionKey);
        self::assertSame(1, $attempt->questions()[0]->versionNumber);
        self::assertSame(0.0, $attempt->scorePercent());
    }
}
