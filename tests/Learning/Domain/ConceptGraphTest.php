<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\ConceptGraph;
use App\Learning\Domain\ConceptNode;
use App\Learning\Domain\Exception\InvalidConceptGraph;
use PHPUnit\Framework\TestCase;

final class ConceptGraphTest extends TestCase
{
    public function testTopologicalOrderPutsPrerequisitesFirstAndKeepsInsertionOrder(): void
    {
        $graph = new ConceptGraph([
            new ConceptNode('routing', 'Routing', ['http', 'di']),
            new ConceptNode('http', 'HTTP'),
            new ConceptNode('forms', 'Forms'),
            new ConceptNode('di', 'DI', ['http']),
        ]);

        self::assertSame(['http', 'forms', 'di', 'routing'], $graph->topologicalOrder());
        self::assertSame(['http', 'di'], $graph->prerequisitesOf('routing'));
    }

    public function testCycleIsRejected(): void
    {
        $this->expectException(InvalidConceptGraph::class);

        new ConceptGraph([
            new ConceptNode('a', 'A', ['b']),
            new ConceptNode('b', 'B', ['c']),
            new ConceptNode('c', 'C', ['a']),
        ]);
    }

    public function testSelfPrerequisiteIsACycle(): void
    {
        $this->expectException(InvalidConceptGraph::class);

        new ConceptGraph([new ConceptNode('a', 'A', ['a'])]);
    }

    public function testUnknownPrerequisiteIsRejected(): void
    {
        $this->expectException(InvalidConceptGraph::class);
        $this->expectExceptionMessage('unknown prerequisite "ghost"');

        new ConceptGraph([new ConceptNode('a', 'A', ['ghost'])]);
    }

    public function testDuplicateConceptIsRejected(): void
    {
        $this->expectException(InvalidConceptGraph::class);

        new ConceptGraph([new ConceptNode('a', 'A'), new ConceptNode('a', 'A again')]);
    }
}
