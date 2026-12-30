<?php

declare(strict_types=1);

namespace App\Content\Application\Handler;

use App\Content\Application\Port\GeneratedQuestion;
use App\Content\Application\Port\GenerationRequest;
use App\Content\Application\Port\QuestionGeneratorPort;
use App\Content\Application\Port\SourceChunk;
use App\Content\Domain\Citation;
use App\Content\Domain\CertificationTrack;
use App\Content\Domain\ConceptNode;
use App\Content\Domain\Exception\InvalidQuestion;
use App\Content\Domain\ExamObjective;
use App\Content\Domain\QuestionVersion;
use App\Shared\Domain\Clock;
use Psr\Log\LoggerInterface;

/**
 * Pipeline step 2 (generate): turns the LLM output into validated, citation-checked question versions.
 * Questions that cite chunks we did not provide, or break the content invariants, are dropped.
 */
final class QuestionDrafter
{
    public function __construct(
        private readonly QuestionGeneratorPort $generator,
        private readonly Clock $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param list<SourceChunk> $chunks
     *
     * @return list<array{concept: ConceptNode, version: QuestionVersion}>
     */
    public function draft(CertificationTrack $track, ExamObjective $objective, array $chunks, int $count, int $versionNumber): array
    {
        $generated = $this->generator->generate(new GenerationRequest($track->name(), $objective->title, $objective->concepts, $chunks, $count));

        $byId = [];
        foreach ($chunks as $chunk) {
            $byId[$chunk->id] = $chunk;
        }
        $concepts = [];
        foreach ($objective->concepts as $concept) {
            $concepts[$concept->id] = $concept;
        }

        $drafts = [];
        foreach (array_slice($generated, 0, $count) as $question) {
            $concept = $concepts[$question->conceptId] ?? null;
            if (null === $concept) {
                $this->logger->warning('Generated question targets an unknown concept; skipped.', ['objective' => $objective->id, 'concept' => $question->conceptId]);
                continue;
            }

            try {
                $drafts[] = ['concept' => $concept, 'version' => $this->toVersion($question, $byId, $versionNumber)];
            } catch (InvalidQuestion $e) {
                $this->logger->warning('Generated question rejected: '.$e->getMessage(), ['objective' => $objective->id]);
            }
        }

        return $drafts;
    }

    /** @param array<string, SourceChunk> $provided */
    private function toVersion(GeneratedQuestion $question, array $provided, int $versionNumber): QuestionVersion
    {
        $citations = [];
        foreach (array_unique($question->citedChunkIds) as $chunkId) {
            if (!isset($provided[$chunkId])) {
                throw new InvalidQuestion(sprintf('Cites chunk "%s" which was not provided.', $chunkId));
            }
            $citations[] = new Citation($chunkId, $provided[$chunkId]->contentHash);
        }

        return new QuestionVersion(
            $versionNumber,
            $question->stem,
            $question->options,
            $question->bloomLevel,
            $citations,
            $this->clock->now(),
            $question->model,
        );
    }
}
