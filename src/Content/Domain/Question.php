<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidQuestion;
use App\Content\Domain\Exception\InvalidTransition;

/**
 * Aggregate root: a question, its immutable versions and its place in the quality-gate lifecycle.
 * Pure PHP; persisted through external mapping (versions/critique use custom Mongo types in Infrastructure).
 */
final class Question
{
    private string $id;
    private string $trackId;
    private string $blueprintVersionId;
    private string $domainId;
    private string $objectiveId;
    private string $conceptId;
    private QuestionStatus $status;

    /** @var list<QuestionVersion> */
    private array $versions;

    private ?Critique $critique = null;

    /** @var list<string> denormalised chunk ids cited by the current version (staleness lookups) */
    private array $citedChunkIds;

    private ?string $approvedBy = null;
    private ?string $staleReason = null;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;
    private ?\DateTimeImmutable $publishedAt = null;

    private function __construct()
    {
    }

    public static function draft(
        string $id,
        string $trackId,
        string $blueprintVersionId,
        string $domainId,
        string $objectiveId,
        string $conceptId,
        QuestionVersion $firstVersion,
    ): self {
        if (1 !== $firstVersion->number) {
            throw new InvalidQuestion('The first version of a question is number 1.');
        }

        $question = new self();
        $question->id = $id;
        $question->trackId = $trackId;
        $question->blueprintVersionId = $blueprintVersionId;
        $question->domainId = $domainId;
        $question->objectiveId = $objectiveId;
        $question->conceptId = $conceptId;
        $question->status = QuestionStatus::Draft;
        $question->versions = [$firstVersion];
        $question->citedChunkIds = $firstVersion->citedChunkIds();
        $question->createdAt = $question->updatedAt = $firstVersion->createdAt;

        return $question;
    }

    /** Stores the critic's verdict; a passing verdict promotes DRAFT to AI_VERIFIED, a failing one keeps it a DRAFT. */
    public function recordCritique(Critique $critique): void
    {
        if (QuestionStatus::Draft !== $this->status) {
            throw new InvalidTransition(sprintf('Only a DRAFT can be critiqued, this question is %s.', $this->status->value));
        }
        if ($critique->versionNumber !== $this->currentVersion()->number) {
            throw new InvalidQuestion('The critique targets an outdated version.');
        }

        $this->critique = $critique;
        if ($critique->passed) {
            $this->transitionTo(QuestionStatus::AiVerified, $critique->at);
        } else {
            $this->updatedAt = $critique->at;
        }
    }

    public function approve(string $reviewer, \DateTimeImmutable $at): void
    {
        $this->transitionTo(QuestionStatus::HumanApproved, $at);
        $this->approvedBy = $reviewer;
    }

    /** Reviewer sends an AI-verified question back for rework. */
    public function reject(\DateTimeImmutable $at): void
    {
        $this->transitionTo(QuestionStatus::Draft, $at);
    }

    public function publish(\DateTimeImmutable $at): void
    {
        $this->transitionTo(QuestionStatus::Published, $at);
        $this->publishedAt = $at;
    }

    /** Idempotent: staleness may be reported several times for the same upstream change. */
    public function markStale(string $reason, \DateTimeImmutable $at): void
    {
        if (QuestionStatus::Stale === $this->status) {
            return;
        }

        $this->transitionTo(QuestionStatus::Stale, $at);
        $this->staleReason = $reason;
        $this->publishedAt = null;
    }

    /** Adds a new immutable version (regenerated from fresh docs) and restarts the quality gate. */
    public function revise(QuestionVersion $version): void
    {
        if (!in_array($this->status, [QuestionStatus::Stale, QuestionStatus::Draft], true)) {
            throw new InvalidTransition(sprintf('A %s question cannot be revised; mark it stale first.', $this->status->value));
        }
        if ($version->number !== $this->currentVersion()->number + 1) {
            throw new InvalidQuestion('A revision must be the next version number.');
        }

        $this->versions[] = $version;
        $this->citedChunkIds = $version->citedChunkIds();
        $this->critique = null;
        $this->approvedBy = null;
        $this->staleReason = null;
        $this->publishedAt = null;
        if (QuestionStatus::Stale === $this->status) {
            $this->transitionTo(QuestionStatus::Draft, $version->createdAt);
        } else {
            $this->updatedAt = $version->createdAt;
        }
    }

    public function isPublished(): bool
    {
        return QuestionStatus::Published === $this->status;
    }

    public function currentVersion(): QuestionVersion
    {
        return $this->versions[count($this->versions) - 1];
    }

    public function id(): string
    {
        return $this->id;
    }

    public function trackId(): string
    {
        return $this->trackId;
    }

    public function blueprintVersionId(): string
    {
        return $this->blueprintVersionId;
    }

    public function domainId(): string
    {
        return $this->domainId;
    }

    public function objectiveId(): string
    {
        return $this->objectiveId;
    }

    public function conceptId(): string
    {
        return $this->conceptId;
    }

    public function status(): QuestionStatus
    {
        return $this->status;
    }

    /** @return list<QuestionVersion> */
    public function versions(): array
    {
        return $this->versions;
    }

    public function critique(): ?Critique
    {
        return $this->critique;
    }

    /** @return list<string> */
    public function citedChunkIds(): array
    {
        return $this->citedChunkIds;
    }

    public function approvedBy(): ?string
    {
        return $this->approvedBy;
    }

    public function staleReason(): ?string
    {
        return $this->staleReason;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function publishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    private function transitionTo(QuestionStatus $target, \DateTimeImmutable $at): void
    {
        if (!$this->status->canTransitionTo($target)) {
            throw InvalidTransition::between($this->status, $target);
        }

        $this->status = $target;
        $this->updatedAt = $at;
    }
}
