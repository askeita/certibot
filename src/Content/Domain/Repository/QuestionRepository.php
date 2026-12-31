<?php

declare(strict_types=1);

namespace App\Content\Domain\Repository;

use App\Content\Domain\Question;
use App\Content\Domain\QuestionStatus;

interface QuestionRepository
{
    public function save(Question $question): void;

    public function find(string $id): ?Question;

    /** @return list<Question> */
    public function findByStatus(QuestionStatus $status, int $limit = 100): array;

    /**
     * Questions (any status but STALE) whose current version cites one of the chunks.
     *
     * @param list<string> $chunkIds
     *
     * @return list<Question>
     */
    public function findActiveCitingChunks(array $chunkIds): array;

    /** @return list<Question> */
    public function findPublishedByBlueprint(string $blueprintVersionId): array;

    public function countForObjective(string $blueprintVersionId, string $objectiveId): int;
}
