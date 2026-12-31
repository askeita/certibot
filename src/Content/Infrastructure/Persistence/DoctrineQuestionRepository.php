<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence;

use App\Content\Domain\Question;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Repository\QuestionRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Query\Builder;

final class DoctrineQuestionRepository implements QuestionRepository
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    public function save(Question $question): void
    {
        $this->documentManager->persist($question);
        $this->documentManager->flush();
    }

    public function find(string $id): ?Question
    {
        return $this->documentManager->find(Question::class, $id);
    }

    public function findByStatus(QuestionStatus $status, int $limit = 100): array
    {
        return $this->run(
            $this->builder()->field('status')->equals($status->value)->sort('updatedAt', 'desc')->limit($limit),
        );
    }

    public function findActiveCitingChunks(array $chunkIds): array
    {
        if ([] === $chunkIds) {
            return [];
        }

        return $this->run(
            $this->builder()
                ->field('citedChunkIds')->in($chunkIds)
                ->field('status')->notEqual(QuestionStatus::Stale->value),
        );
    }

    public function findPublishedByBlueprint(string $blueprintVersionId): array
    {
        return $this->run(
            $this->builder()
                ->field('blueprintVersionId')->equals($blueprintVersionId)
                ->field('status')->equals(QuestionStatus::Published->value),
        );
    }

    public function countForObjective(string $blueprintVersionId, string $objectiveId): int
    {
        return $this->documentManager->getDocumentCollection(Question::class)->countDocuments([
            'blueprint_version_id' => $blueprintVersionId,
            'objective_id' => $objectiveId,
        ]);
    }

    private function builder(): Builder
    {
        return $this->documentManager->createQueryBuilder(Question::class);
    }

    /** @return list<Question> */
    private function run(Builder $builder): array
    {
        return array_values($builder->getQuery()->getIterator()->toArray());
    }
}
