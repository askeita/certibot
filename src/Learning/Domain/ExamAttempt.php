<?php

declare(strict_types=1);

namespace App\Learning\Domain;

use App\Learning\Domain\Exception\ExamAlreadySubmitted;
use App\Learning\Domain\Exception\ExamTimeExpired;
use App\Learning\Domain\Exception\UnknownExamQuestion;

/**
 * One timed exam simulation. The sampled questions (with their correct keys) and the pass threshold
 * are snapshotted at start, so later content edits can never change how this attempt is scored.
 */
final class ExamAttempt
{
    /**
     * @param list<array{questionId: string, versionNumber: int, domainId: string, correctOptionKey: string}> $questions
     * @param array<string, string>                                                                           $answers       questionId => chosen option key
     * @param array<string, float>                                                                            $domainScores  domainId => percent
     */
    private function __construct(
        private string $id,
        private string $userId,
        private string $trackId,
        private string $blueprintVersionId,
        private array $questions,
        private array $answers,
        private \DateTimeImmutable $startedAt,
        private \DateTimeImmutable $deadlineAt,
        private float $passThresholdPercent,
        private ?\DateTimeImmutable $submittedAt,
        private ?float $scorePercent,
        private ?bool $passed,
        private array $domainScores,
    ) {
    }

    /** @param list<ExamQuestionRef> $questions */
    public static function start(
        string $id,
        string $userId,
        ExamBlueprint $blueprint,
        array $questions,
        \DateTimeImmutable $now,
    ): self {
        return new self(
            $id,
            $userId,
            $blueprint->trackId,
            $blueprint->blueprintVersionId,
            array_map(static fn (ExamQuestionRef $q): array => [
                'questionId' => $q->questionId,
                'versionNumber' => $q->versionNumber,
                'domainId' => $q->domainId,
                'correctOptionKey' => $q->correctOptionKey,
            ], $questions),
            [],
            $now,
            $now->modify(sprintf('+%d minutes', $blueprint->durationMinutes)),
            $blueprint->passThresholdPercent,
            null,
            null,
            null,
            [],
        );
    }

    public function answer(string $questionId, string $optionKey, \DateTimeImmutable $now): void
    {
        $this->assertNotSubmitted();
        if ($now > $this->deadlineAt) {
            throw new ExamTimeExpired('The exam time is over.');
        }
        if (!array_any($this->questions, static fn (array $q): bool => $q['questionId'] === $questionId)) {
            throw new UnknownExamQuestion(sprintf('Question "%s" is not part of this exam.', $questionId));
        }

        $this->answers[$questionId] = $optionKey;
    }

    /** Late submission is accepted (auto-submit on timeout): answers can only have been recorded before the deadline. */
    public function submit(\DateTimeImmutable $now): void
    {
        $this->assertNotSubmitted();

        $correct = 0;
        $perDomain = [];
        foreach ($this->questions as $question) {
            $domain = $question['domainId'];
            $perDomain[$domain] ??= ['correct' => 0, 'total' => 0];
            ++$perDomain[$domain]['total'];
            if (($this->answers[$question['questionId']] ?? null) === $question['correctOptionKey']) {
                ++$correct;
                ++$perDomain[$domain]['correct'];
            }
        }

        $this->domainScores = array_map(static fn (array $d): float => $d['correct'] * 100 / $d['total'], $perDomain);
        $this->scorePercent = $correct * 100 / max(1, \count($this->questions));
        $this->passed = $this->scorePercent >= $this->passThresholdPercent;
        $this->submittedAt = $now;
    }

    public function isSubmitted(): bool
    {
        return null !== $this->submittedAt;
    }

    private function assertNotSubmitted(): void
    {
        if (null !== $this->submittedAt) {
            throw new ExamAlreadySubmitted('This exam has already been submitted.');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function trackId(): string
    {
        return $this->trackId;
    }

    public function blueprintVersionId(): string
    {
        return $this->blueprintVersionId;
    }

    /** @return list<ExamQuestionRef> */
    public function questions(): array
    {
        return array_map(static fn (array $q): ExamQuestionRef => new ExamQuestionRef(
            $q['questionId'],
            $q['versionNumber'],
            $q['domainId'],
            $q['correctOptionKey'],
        ), $this->questions);
    }

    /** @return array<string, string> */
    public function answers(): array
    {
        return $this->answers;
    }

    public function startedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function deadlineAt(): \DateTimeImmutable
    {
        return $this->deadlineAt;
    }

    public function passThresholdPercent(): float
    {
        return $this->passThresholdPercent;
    }

    public function submittedAt(): ?\DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function scorePercent(): ?float
    {
        return $this->scorePercent;
    }

    public function passed(): ?bool
    {
        return $this->passed;
    }

    /** @return array<string, float> */
    public function domainScores(): array
    {
        return $this->domainScores;
    }
}
