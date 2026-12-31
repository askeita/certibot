<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\ConceptGraph;
use App\Learning\Domain\ConceptMastery;
use App\Learning\Domain\ConceptNode;
use App\Learning\Domain\FsrsScheduler;
use App\Learning\Domain\LearnItemKind;
use App\Learning\Domain\LearnModePlanner;
use App\Learning\Domain\Rating;
use PHPUnit\Framework\TestCase;

final class LearnModePlannerTest extends TestCase
{
    private FsrsScheduler $scheduler;
    private LearnModePlanner $planner;
    private ConceptGraph $graph;
    private \DateTimeImmutable $t0;

    protected function setUp(): void
    {
        $this->scheduler = new FsrsScheduler();
        $this->planner = new LearnModePlanner();
        $this->t0 = new \DateTimeImmutable('2026-01-01 10:00:00');
        $this->graph = new ConceptGraph([
            new ConceptNode('a', 'A'),
            new ConceptNode('b', 'B', ['a']),
            new ConceptNode('c', 'C', ['b']),
        ]);
    }

    private function mastery(string $conceptId, Rating $rating, \DateTimeImmutable $at): ConceptMastery
    {
        return ConceptMastery::firstReview('m-'.$conceptId, 'u1', $conceptId, $rating, $at, $this->scheduler);
    }

    public function testStartsWithFirstConceptWithoutPrerequisites(): void
    {
        $item = $this->planner->next($this->graph, [], $this->t0);

        self::assertNotNull($item);
        self::assertSame('a', $item->conceptId);
        self::assertSame(LearnItemKind::New, $item->kind);
    }

    public function testNewConceptIsGatedUntilPrerequisitesAreMastered(): void
    {
        $weakA = $this->mastery('a', Rating::Hard, $this->t0);
        self::assertNull($this->planner->next($this->graph, [$weakA], $this->t0));

        $strongA = $this->mastery('a', Rating::Easy, $this->t0);
        $item = $this->planner->next($this->graph, [$strongA], $this->t0);

        self::assertNotNull($item);
        self::assertSame('b', $item->conceptId);
        self::assertSame(LearnItemKind::New, $item->kind);
    }

    public function testMostOverdueReviewComesBeforeNewConcepts(): void
    {
        $a = $this->mastery('a', Rating::Easy, $this->t0);
        $b = $this->mastery('b', Rating::Again, $this->t0->modify('+1 day'));

        $item = $this->planner->next($this->graph, [$a, $b], $this->t0->modify('+60 days'));

        self::assertNotNull($item);
        self::assertSame(LearnItemKind::Review, $item->kind);
        self::assertSame('b', $item->conceptId);
    }

    public function testMostOverdueWinsAmongDueReviews(): void
    {
        $a = $this->mastery('a', Rating::Again, $this->t0->modify('+5 days'));
        $b = $this->mastery('b', Rating::Again, $this->t0);

        $item = $this->planner->next($this->graph, [$a, $b], $this->t0->modify('+30 days'));

        self::assertNotNull($item);
        self::assertSame('b', $item->conceptId);
    }

    public function testReturnsNullWhenNothingToDo(): void
    {
        $masteries = [
            $this->mastery('a', Rating::Easy, $this->t0),
            $this->mastery('b', Rating::Easy, $this->t0),
            $this->mastery('c', Rating::Easy, $this->t0),
        ];

        self::assertNull($this->planner->next($this->graph, $masteries, $this->t0));
    }
}
