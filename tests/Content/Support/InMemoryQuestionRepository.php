<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Domain\Question;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Repository\QuestionRepository;

final class InMemoryQuestionRepository implements QuestionRepository
{
    /** @var array<string, Question> */
    public array $questions = [];

    public function save(Question $question): void
    {
        $this->questions[$question->id()] = $question;
    }

    public function find(string $id): ?Question
    {
        return $this->questions[$id] ?? null;
    }

    public function findByStatus(QuestionStatus $status, int $limit = 100): array
    {
        return array_slice(array_values(array_filter($this->questions, static fn (Question $q): bool => $q->status() === $status)), 0, $limit);
    }

    public function findActiveCitingChunks(array $chunkIds): array
    {
        return array_values(array_filter(
            $this->questions,
            static fn (Question $q): bool => QuestionStatus::Stale !== $q->status() && [] !== array_intersect($q->citedChunkIds(), $chunkIds),
        ));
    }

    public function findPublishedByBlueprint(string $blueprintVersionId): array
    {
        return array_values(array_filter(
            $this->questions,
            static fn (Question $q): bool => $q->isPublished() && $q->blueprintVersionId() === $blueprintVersionId,
        ));
    }

    public function countForObjective(string $blueprintVersionId, string $objectiveId): int
    {
        return count(array_filter(
            $this->questions,
            static fn (Question $q): bool => $q->blueprintVersionId() === $blueprintVersionId && $q->objectiveId() === $objectiveId,
        ));
    }
}
