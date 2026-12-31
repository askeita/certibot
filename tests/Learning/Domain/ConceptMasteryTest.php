<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\ConceptMastery;
use App\Learning\Domain\FsrsScheduler;
use App\Learning\Domain\Rating;
use PHPUnit\Framework\TestCase;

final class ConceptMasteryTest extends TestCase
{
    private FsrsScheduler $scheduler;
    private \DateTimeImmutable $t0;

    protected function setUp(): void
    {
        $this->scheduler = new FsrsScheduler();
        $this->t0 = new \DateTimeImmutable('2026-01-01 10:00:00');
    }

    public function testFirstReviewSchedulesNextReview(): void
    {
        $mastery = ConceptMastery::firstReview('m1', 'u1', 'c1', Rating::Good, $this->t0, $this->scheduler);

        self::assertSame(1, $mastery->reps());
        self::assertSame(0, $mastery->lapses());
        self::assertFalse($mastery->isDueAt($this->t0));
        self::assertFalse($mastery->isDueAt($this->t0->modify('+2 days')));
        self::assertTrue($mastery->isDueAt($this->t0->modify('+3 days')));
    }

    public function testMasteryRequiresStabilityThreshold(): void
    {
        $weak = ConceptMastery::firstReview('m1', 'u1', 'c1', Rating::Hard, $this->t0, $this->scheduler);
        $strong = ConceptMastery::firstReview('m2', 'u1', 'c2', Rating::Easy, $this->t0, $this->scheduler);

        self::assertFalse($weak->isMastered());
        self::assertTrue($strong->isMastered());
    }

    public function testGoodReviewsOnScheduleBuildMastery(): void
    {
        $mastery = ConceptMastery::firstReview('m1', 'u1', 'c1', Rating::Again, $this->t0, $this->scheduler);
        self::assertFalse($mastery->isMastered());

        $now = $this->t0;
        for ($i = 0; $i < 4; ++$i) {
            $now = $mastery->nextReviewAt();
            $mastery->review(Rating::Good, $now, $this->scheduler);
        }

        self::assertTrue($mastery->isMastered());
        self::assertSame(5, $mastery->reps());
        self::assertSame(0, $mastery->lapses());
    }

    public function testAgainCountsLapseAndShrinksStability(): void
    {
        $mastery = ConceptMastery::firstReview('m1', 'u1', 'c1', Rating::Easy, $this->t0, $this->scheduler);
        $stability = $mastery->stability();

        $mastery->review(Rating::Again, $mastery->nextReviewAt(), $this->scheduler);

        self::assertSame(1, $mastery->lapses());
        self::assertSame(2, $mastery->reps());
        self::assertLessThan($stability, $mastery->stability());
        self::assertFalse($mastery->isMastered());
    }
}
