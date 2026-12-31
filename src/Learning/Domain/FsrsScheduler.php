<?php

declare(strict_types=1);

namespace App\Learning\Domain;

/** FSRS-5 spaced repetition scheduler (https://github.com/open-spaced-repetition/fsrs4anki). Pure and stateless. */
final class FsrsScheduler
{
    public const DEFAULT_WEIGHTS = [
        0.40255, 1.18385, 3.173, 15.69105, 7.1949, 0.5345, 1.4604, 0.0046, 1.54575, 0.1192,
        1.01925, 1.9395, 0.11, 0.29605, 2.2698, 0.2315, 2.9898, 0.51655, 0.6621,
    ];

    private const DECAY = -0.5;
    private const FACTOR = 19 / 81;
    private const MIN_STABILITY = 0.01;
    private const MIN_DIFFICULTY = 1.0;
    private const MAX_DIFFICULTY = 10.0;

    /** @var list<float> */
    private array $w;

    /** @param list<float> $weights */
    public function __construct(
        array $weights = self::DEFAULT_WEIGHTS,
        private readonly float $desiredRetention = 0.9,
        private readonly int $maximumIntervalDays = 36500,
    ) {
        if (19 !== \count($weights)) {
            throw new \InvalidArgumentException('FSRS-5 requires exactly 19 weights.');
        }
        if ($desiredRetention <= 0.0 || $desiredRetention >= 1.0) {
            throw new \InvalidArgumentException('Desired retention must be between 0 and 1 (exclusive).');
        }

        $this->w = $weights;
    }

    public function retrievability(float $stability, float $elapsedDays): float
    {
        return (1 + self::FACTOR * max(0.0, $elapsedDays) / $stability) ** self::DECAY;
    }

    public function first(Rating $rating): ScheduledReview
    {
        $state = new MemoryState(
            $this->clampStability($this->w[$rating->value - 1]),
            $this->initialDifficulty($rating),
        );

        return new ScheduledReview($state, $this->interval($state->stability));
    }

    public function next(MemoryState $state, Rating $rating, float $elapsedDays): ScheduledReview
    {
        $elapsedDays = max(0.0, $elapsedDays);
        $difficulty = $this->nextDifficulty($state->difficulty, $rating);

        if ($elapsedDays < 1.0) {
            $stability = $this->shortTermStability($state->stability, $rating);
        } elseif (Rating::Again === $rating) {
            $stability = $this->forgetStability($state, $this->retrievability($state->stability, $elapsedDays));
        } else {
            $stability = $this->recallStability($state, $rating, $this->retrievability($state->stability, $elapsedDays));
        }

        $next = new MemoryState($this->clampStability($stability), $difficulty);

        return new ScheduledReview($next, $this->interval($next->stability));
    }

    private function initialDifficulty(Rating $rating): float
    {
        return $this->clampDifficulty($this->w[4] - exp($this->w[5] * ($rating->value - 1)) + 1);
    }

    private function nextDifficulty(float $difficulty, Rating $rating): float
    {
        $delta = -$this->w[6] * ($rating->value - 3);
        $damped = $difficulty + $delta * (self::MAX_DIFFICULTY - $difficulty) / 9;
        $reverted = $this->w[7] * $this->initialDifficulty(Rating::Easy) + (1 - $this->w[7]) * $damped;

        return $this->clampDifficulty($reverted);
    }

    private function shortTermStability(float $stability, Rating $rating): float
    {
        $next = $stability * exp($this->w[17] * ($rating->value - 3 + $this->w[18]));

        return $rating->value >= Rating::Good->value ? max($next, $stability) : $next;
    }

    private function recallStability(MemoryState $state, Rating $rating, float $retrievability): float
    {
        $hardPenalty = Rating::Hard === $rating ? $this->w[15] : 1.0;
        $easyBonus = Rating::Easy === $rating ? $this->w[16] : 1.0;

        return $state->stability * (1 + exp($this->w[8])
            * (11 - $state->difficulty)
            * $state->stability ** -$this->w[9]
            * (exp((1 - $retrievability) * $this->w[10]) - 1)
            * $hardPenalty
            * $easyBonus);
    }

    private function forgetStability(MemoryState $state, float $retrievability): float
    {
        $forgotten = $this->w[11]
            * $state->difficulty ** -$this->w[12]
            * (($state->stability + 1) ** $this->w[13] - 1)
            * exp((1 - $retrievability) * $this->w[14]);

        return min($forgotten, $state->stability / exp($this->w[17] * $this->w[18]));
    }

    private function interval(float $stability): int
    {
        $days = $stability / self::FACTOR * ($this->desiredRetention ** (1 / self::DECAY) - 1);

        return (int) min($this->maximumIntervalDays, max(1, round($days)));
    }

    private function clampStability(float $stability): float
    {
        return max(self::MIN_STABILITY, $stability);
    }

    private function clampDifficulty(float $difficulty): float
    {
        return min(self::MAX_DIFFICULTY, max(self::MIN_DIFFICULTY, $difficulty));
    }
}
