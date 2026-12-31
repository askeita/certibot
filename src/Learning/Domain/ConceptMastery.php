<?php

declare(strict_types=1);

namespace App\Learning\Domain;

/** A user's FSRS memory of one concept. */
final class ConceptMastery
{
    public const MASTERY_STABILITY_DAYS = 4.0;

    private function __construct(
        private string $id,
        private string $userId,
        private string $conceptId,
        private float $stability,
        private float $difficulty,
        private \DateTimeImmutable $nextReviewAt,
        private \DateTimeImmutable $lastReviewAt,
        private int $reps,
        private int $lapses,
    ) {
    }

    public static function firstReview(
        string $id,
        string $userId,
        string $conceptId,
        Rating $rating,
        \DateTimeImmutable $now,
        FsrsScheduler $scheduler,
    ): self {
        $scheduled = $scheduler->first($rating);

        return new self(
            $id,
            $userId,
            $conceptId,
            $scheduled->state->stability,
            $scheduled->state->difficulty,
            $now->modify(sprintf('+%d days', $scheduled->intervalDays)),
            $now,
            1,
            0,
        );
    }

    public function review(Rating $rating, \DateTimeImmutable $now, FsrsScheduler $scheduler): void
    {
        $elapsedDays = max(0, $now->getTimestamp() - $this->lastReviewAt->getTimestamp()) / 86400;
        $scheduled = $scheduler->next(new MemoryState($this->stability, $this->difficulty), $rating, $elapsedDays);

        $this->stability = $scheduled->state->stability;
        $this->difficulty = $scheduled->state->difficulty;
        $this->nextReviewAt = $now->modify(sprintf('+%d days', $scheduled->intervalDays));
        $this->lastReviewAt = $now;
        ++$this->reps;
        if (Rating::Again === $rating) {
            ++$this->lapses;
        }
    }

    public function isDueAt(\DateTimeImmutable $now): bool
    {
        return $this->nextReviewAt <= $now;
    }

    public function isMastered(): bool
    {
        return $this->stability >= self::MASTERY_STABILITY_DAYS;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function conceptId(): string
    {
        return $this->conceptId;
    }

    public function stability(): float
    {
        return $this->stability;
    }

    public function difficulty(): float
    {
        return $this->difficulty;
    }

    public function nextReviewAt(): \DateTimeImmutable
    {
        return $this->nextReviewAt;
    }

    public function lastReviewAt(): \DateTimeImmutable
    {
        return $this->lastReviewAt;
    }

    public function reps(): int
    {
        return $this->reps;
    }

    public function lapses(): int
    {
        return $this->lapses;
    }
}
