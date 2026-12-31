<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidBlueprint;

/**
 * Official exam objective. `searchTerms` drive documentation retrieval; `chunkIds` is the result of the
 * "map" pipeline step (objective -> exact documentation chunks).
 */
final readonly class ExamObjective
{
    /**
     * @param list<ConceptNode> $concepts
     * @param list<string>      $searchTerms
     * @param list<string>      $chunkIds
     */
    public function __construct(
        public string $id,
        public string $title,
        public array $concepts,
        public array $searchTerms = [],
        public array $chunkIds = [],
    ) {
        if ('' === trim($id) || '' === trim($title)) {
            throw new InvalidBlueprint('An objective needs an id and a title.');
        }
        if ([] === $concepts) {
            throw new InvalidBlueprint(sprintf('Objective "%s" needs at least one concept.', $id));
        }
    }

    /** @param list<string> $chunkIds */
    public function withChunkIds(array $chunkIds): self
    {
        return new self($this->id, $this->title, $this->concepts, $this->searchTerms, $chunkIds);
    }

    /** @return list<string> */
    public function retrievalTerms(): array
    {
        return [] !== $this->searchTerms ? $this->searchTerms : [$this->title];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'concepts' => array_map(static fn (ConceptNode $concept): array => $concept->toArray(), $this->concepts),
            'searchTerms' => $this->searchTerms,
            'chunkIds' => $this->chunkIds,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['title'],
            array_map(ConceptNode::fromArray(...), array_values($data['concepts'] ?? [])),
            array_map('strval', array_values($data['searchTerms'] ?? [])),
            array_map('strval', array_values($data['chunkIds'] ?? [])),
        );
    }
}
