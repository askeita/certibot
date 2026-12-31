<?php

declare(strict_types=1);

namespace App\Learning\Domain;

use App\Learning\Domain\Exception\InvalidConceptGraph;

/** Prerequisite DAG of a track's concepts. Not persisted: built from the published content. */
final class ConceptGraph
{
    /** @var array<string, ConceptNode> insertion-ordered */
    private array $nodes = [];

    /** @var list<string> */
    private array $order;

    /** @param list<ConceptNode> $nodes */
    public function __construct(array $nodes)
    {
        foreach ($nodes as $node) {
            if (isset($this->nodes[$node->id])) {
                throw new InvalidConceptGraph(sprintf('Duplicate concept "%s".', $node->id));
            }
            $this->nodes[$node->id] = $node;
        }

        foreach ($this->nodes as $node) {
            foreach ($node->prerequisiteIds as $prerequisiteId) {
                if (!isset($this->nodes[$prerequisiteId])) {
                    throw new InvalidConceptGraph(sprintf('Concept "%s" has unknown prerequisite "%s".', $node->id, $prerequisiteId));
                }
            }
        }

        $this->order = $this->sort();
    }

    /** @return list<string> prerequisites always precede dependants; ties keep insertion order */
    public function topologicalOrder(): array
    {
        return $this->order;
    }

    /** @return list<string> */
    public function conceptIds(): array
    {
        return array_keys($this->nodes);
    }

    /** @return list<string> */
    public function prerequisitesOf(string $conceptId): array
    {
        return ($this->nodes[$conceptId] ?? throw new InvalidConceptGraph(sprintf('Unknown concept "%s".', $conceptId)))->prerequisiteIds;
    }

    /** @return list<string> */
    private function sort(): array
    {
        $emitted = [];
        $order = [];

        while (\count($order) < \count($this->nodes)) {
            $progressed = false;
            foreach ($this->nodes as $id => $node) {
                if (isset($emitted[$id])) {
                    continue;
                }
                if (array_all($node->prerequisiteIds, static fn (string $p): bool => isset($emitted[$p]))) {
                    $emitted[$id] = true;
                    $order[] = (string) $id;
                    $progressed = true;
                    break;
                }
            }

            if (!$progressed) {
                throw new InvalidConceptGraph('The concept graph contains a prerequisite cycle.');
            }
        }

        return $order;
    }
}
