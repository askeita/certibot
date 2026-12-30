<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\FsrsScheduler;
use App\Learning\Domain\MemoryState;
use App\Learning\Domain\Rating;
use PHPUnit\Framework\TestCase;

final class FsrsSchedulerTest extends TestCase
{
    private FsrsScheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new FsrsScheduler();
    }

    public function testFirstReviewIntervalsGrowWithRating(): void
    {
        $intervals = array_map(fn (Rating $r): int => $this->scheduler->first($r)->intervalDays, Rating::cases());

        self::assertSame([1, 1, 3, 16], $intervals);
    }

    public function testAgainLowersStabilityAndRaisesDifficultyComparedToGood(): void
    {
        $state = new MemoryState(10.0, 5.0);

        $again = $this->scheduler->next($state, Rating::Again, 10);
        $good = $this->scheduler->next($state, Rating::Good, 10);

        self::assertLessThan($state->stability, $again->state->stability);
        self::assertLessThan($good->state->stability, $again->state->stability);
        self::assertGreaterThan($good->state->difficulty, $again->state->difficulty);
        self::assertGreaterThan($state->difficulty, $again->state->difficulty);
        self::assertGreaterThan($state->stability, $good->state->stability);
    }

    public function testIntervalsAreMonotoneInRatingAndWholeDays(): void
    {
        $state = new MemoryState(10.0, 5.0);

        $intervals = array_map(fn (Rating $r): int => $this->scheduler->next($state, $r, 10)->intervalDays, Rating::cases());

        [$again, $hard, $good, $easy] = $intervals;
        self::assertLessThanOrEqual($hard, $again);
        self::assertLessThan($good, $hard);
        self::assertLessThan($easy, $good);
        self::assertGreaterThanOrEqual(1, $again);
    }

    public function testIntervalGrowsWithRepeatedGoodReviewsOnSchedule(): void
    {
        $review = $this->scheduler->first(Rating::Good);
        $previous = $review->intervalDays;

        for ($i = 0; $i < 5; ++$i) {
            $review = $this->scheduler->next($review->state, Rating::Good, $review->intervalDays);
            self::assertGreaterThan($previous, $review->intervalDays);
            $previous = $review->intervalDays;
        }
    }

    public function testRetrievabilityIsDesiredRetentionAtStability(): void
    {
        self::assertEqualsWithDelta(0.9, $this->scheduler->retrievability(7.5, 7.5), 1e-9);
        self::assertEqualsWithDelta(1.0, $this->scheduler->retrievability(7.5, 0), 1e-9);
        self::assertLessThan(0.9, $this->scheduler->retrievability(7.5, 20));
    }

    public function testSameDayReviewUsesShortTermStability(): void
    {
        $state = new MemoryState(2.0, 5.0);

        $again = $this->scheduler->next($state, Rating::Again, 0.2);
        $good = $this->scheduler->next($state, Rating::Good, 0.2);

        $w = FsrsScheduler::DEFAULT_WEIGHTS;
        self::assertEqualsWithDelta(2.0 * exp($w[17] * (1 - 3 + $w[18])), $again->state->stability, 1e-9);
        self::assertGreaterThanOrEqual($state->stability, $good->state->stability);
    }

    public function testDifficultyStaysWithinBounds(): void
    {
        $hardest = new MemoryState(5.0, 10.0);
        $easiest = new MemoryState(5.0, 1.0);

        for ($i = 0; $i < 50; ++$i) {
            $hardest = $this->scheduler->next($hardest, Rating::Again, 5)->state;
            $easiest = $this->scheduler->next($easiest, Rating::Easy, 5)->state;
        }

        self::assertLessThanOrEqual(10.0, $hardest->difficulty);
        self::assertGreaterThanOrEqual(1.0, $easiest->difficulty);
        self::assertGreaterThanOrEqual(0.01, $hardest->stability);
    }

    public function testForgettingStabilityNeverExceedsPreviousStability(): void
    {
        $state = new MemoryState(30.0, 3.0);

        self::assertLessThan(30.0, $this->scheduler->next($state, Rating::Again, 40)->state->stability);
    }

    public function testRejectsWrongWeightCount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new FsrsScheduler([1.0, 2.0]);
    }
}
