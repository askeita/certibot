<?php

declare(strict_types=1);

namespace App\Tests\Learning\Application;

use App\Learning\Application\Command\ReviewConcept;
use App\Learning\Application\Exception\AccessDenied;
use App\Learning\Application\Handler\GetNextLearnItemHandler;
use App\Learning\Application\Handler\ReviewConceptHandler;
use App\Learning\Application\Query\GetNextLearnItem;
use App\Learning\Domain\ConceptGraph;
use App\Learning\Domain\ConceptNode;
use App\Learning\Domain\FsrsScheduler;
use App\Learning\Domain\LearnItemKind;
use App\Learning\Domain\LearnModePlanner;
use App\Learning\Domain\Rating;
use App\Tests\Learning\Support\FakeConceptGraphProvider;
use App\Tests\Learning\Support\FakeTrackAccessChecker;
use App\Tests\Learning\Support\InMemoryConceptMasteryRepository;
use App\Tests\Shared\FrozenClock;
use App\Tests\Shared\SequentialIdGenerator;
use PHPUnit\Framework\TestCase;

final class LearnHandlersTest extends TestCase
{
    private FrozenClock $clock;
    private FakeTrackAccessChecker $access;
    private InMemoryConceptMasteryRepository $masteries;
    private ReviewConceptHandler $review;
    private GetNextLearnItemHandler $next;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock('2026-01-15 12:00:00');
        $this->access = new FakeTrackAccessChecker();
        $this->masteries = new InMemoryConceptMasteryRepository();

        $this->review = new ReviewConceptHandler($this->masteries, new FsrsScheduler(), $this->clock, new SequentialIdGenerator());
        $this->next = new GetNextLearnItemHandler(
            $this->access,
            new FakeConceptGraphProvider(new ConceptGraph([new ConceptNode('a', 'A'), new ConceptNode('b', 'B', ['a'])])),
            $this->masteries,
            new LearnModePlanner(),
            $this->clock,
        );
    }

    public function testFirstReviewCreatesMasteryAndLaterReviewUpdatesIt(): void
    {
        $created = ($this->review)(new ReviewConcept('u1', 'a', Rating::Good));
        self::assertSame(1, $created->reps());

        $this->clock->advance('+3 days');
        $updated = ($this->review)(new ReviewConcept('u1', 'a', Rating::Good));

        self::assertSame($created, $updated);
        self::assertSame(2, $updated->reps());
        self::assertCount(1, $this->masteries->items);
    }

    public function testLearnModeUnlocksNextConceptThenSchedulesReview(): void
    {
        $item = ($this->next)(new GetNextLearnItem('u1', 'track'));
        self::assertSame('a', $item?->conceptId);
        self::assertSame(LearnItemKind::New, $item->kind);

        ($this->review)(new ReviewConcept('u1', 'a', Rating::Easy));
        $item = ($this->next)(new GetNextLearnItem('u1', 'track'));
        self::assertSame('b', $item?->conceptId);

        $this->clock->advance('+60 days');
        $item = ($this->next)(new GetNextLearnItem('u1', 'track'));
        self::assertSame('a', $item?->conceptId);
        self::assertSame(LearnItemKind::Review, $item->kind);
    }

    public function testLearnModeIsDeniedWithoutTrackAccess(): void
    {
        $this->access->allowed = false;

        $this->expectException(AccessDenied::class);
        ($this->next)(new GetNextLearnItem('u1', 'track'));
    }
}
