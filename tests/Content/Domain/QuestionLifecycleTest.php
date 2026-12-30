<?php

declare(strict_types=1);

namespace App\Tests\Content\Domain;

use App\Content\Domain\AnswerOption;
use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\Citation;
use App\Content\Domain\ConceptNode;
use App\Content\Domain\Critique;
use App\Content\Domain\Exception\InvalidBlueprint;
use App\Content\Domain\Exception\InvalidQuestion;
use App\Content\Domain\Exception\InvalidTransition;
use App\Content\Domain\ExamDomain;
use App\Content\Domain\ExamObjective;
use App\Content\Domain\Question;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\QuestionVersion;
use App\Tests\Content\Support\ContentFixtures;
use PHPUnit\Framework\TestCase;

final class QuestionLifecycleTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-02-01 10:00:00');
    }

    public function testHappyPathToPublished(): void
    {
        $question = $this->draft();
        $this->assertSame(QuestionStatus::Draft, $question->status());

        $question->recordCritique(new Critique(1, true, [], 'critic', $this->now));
        $question->approve('admin@example.com', $this->now);
        $question->publish($this->now);

        $this->assertTrue($question->isPublished());
        $this->assertSame('admin@example.com', $question->approvedBy());
        $this->assertSame('C', $question->currentVersion()->correctOptionKey());
    }

    public function testFailedCritiqueKeepsDraftAndCannotBeApproved(): void
    {
        $question = $this->draft();
        $question->recordCritique(new Critique(1, false, ['ambiguous wording'], 'critic', $this->now));

        $this->assertSame(QuestionStatus::Draft, $question->status());
        $this->assertSame(['ambiguous wording'], $question->critique()?->issues);

        $this->expectException(InvalidTransition::class);
        $question->approve('admin', $this->now);
    }

    public function testCannotSkipTheHumanGate(): void
    {
        $question = $this->draft();
        $question->recordCritique(new Critique(1, true, [], 'critic', $this->now));

        $this->expectException(InvalidTransition::class);
        $question->publish($this->now);
    }

    public function testCritiqueOfAnOutdatedVersionIsRefused(): void
    {
        $this->expectException(InvalidQuestion::class);
        $this->draft()->recordCritique(new Critique(2, true, [], 'critic', $this->now));
    }

    public function testStaleIsIdempotentAndHidesPublishedQuestions(): void
    {
        $question = $this->published();

        $question->markStale('docs changed', $this->now);
        $question->markStale('docs changed again', $this->now);

        $this->assertSame(QuestionStatus::Stale, $question->status());
        $this->assertFalse($question->isPublished());
        $this->assertSame('docs changed', $question->staleReason());
        $this->assertNull($question->publishedAt());
    }

    public function testRevisionKeepsOldVersionsImmutableAndRestartsTheGate(): void
    {
        $question = $this->published();
        $original = $question->currentVersion();
        $question->markStale('docs changed', $this->now);

        $question->revise(ContentFixtures::version(2, 'chunk-9', 'hash-9'));

        $this->assertSame(QuestionStatus::Draft, $question->status());
        $this->assertCount(2, $question->versions());
        $this->assertSame($original, $question->versions()[0]);
        $this->assertSame(['chunk-9'], $question->citedChunkIds());
        $this->assertNull($question->critique());
        $this->assertNull($question->approvedBy());
    }

    public function testPublishedQuestionCannotBeRevisedWithoutBeingStale(): void
    {
        $this->expectException(InvalidTransition::class);
        $this->published()->revise(ContentFixtures::version(2));
    }

    public function testRevisionMustBeTheNextVersion(): void
    {
        $question = $this->draft();

        $this->expectException(InvalidQuestion::class);
        $question->revise(ContentFixtures::version(3));
    }

    public function testVersionInvariants(): void
    {
        $this->assertInvalidVersion(static fn () => new QuestionVersion(1, '', ContentFixtures::options(), \App\Content\Domain\BloomLevel::Apply, [new Citation('c', 'h')], new \DateTimeImmutable(), 'm'));
        $this->assertInvalidVersion(static fn () => new QuestionVersion(1, 'Q', ContentFixtures::options(), \App\Content\Domain\BloomLevel::Apply, [], new \DateTimeImmutable(), 'm'));
        $this->assertInvalidVersion(static fn () => new QuestionVersion(1, 'Q', array_slice(ContentFixtures::options(), 0, 3), \App\Content\Domain\BloomLevel::Apply, [new Citation('c', 'h')], new \DateTimeImmutable(), 'm'));
        $this->assertInvalidVersion(static fn () => new AnswerOption('A', 'text', true, '  '));

        $noCorrect = array_map(static fn (AnswerOption $o): AnswerOption => new AnswerOption($o->key, $o->text, false, $o->explanation), ContentFixtures::options());
        $this->assertInvalidVersion(static fn () => new QuestionVersion(1, 'Q', $noCorrect, \App\Content\Domain\BloomLevel::Apply, [new Citation('c', 'h')], new \DateTimeImmutable(), 'm'));
    }

    public function testVersionSerializationRoundTrip(): void
    {
        $version = ContentFixtures::version(2);

        $this->assertEquals($version, QuestionVersion::fromArray($version->toArray()));
    }

    public function testBlueprintRequiresWeightsSummingTo100(): void
    {
        $this->expectException(InvalidBlueprint::class);
        $this->expectExceptionMessage('add up to 100');
        new BlueprintVersion('t', 'v1', 60, 70, 10, [$this->domain('d1', 50.0, 'o1', 'c1'), $this->domain('d2', 40.0, 'o2', 'c2')]);
    }

    public function testBlueprintRejectsPrerequisiteCyclesAndUnknownPrerequisites(): void
    {
        $cycle = new ExamDomain('d1', 'D', 100.0, [new ExamObjective('o1', 'O', [new ConceptNode('a', 'A', ['b']), new ConceptNode('b', 'B', ['a'])])]);
        try {
            new BlueprintVersion('t', 'v1', 60, 70, 10, [$cycle]);
            $this->fail('A prerequisite cycle must be refused.');
        } catch (InvalidBlueprint $e) {
            $this->assertStringContainsString('cycle', $e->getMessage());
        }

        $unknown = new ExamDomain('d1', 'D', 100.0, [new ExamObjective('o1', 'O', [new ConceptNode('a', 'A', ['ghost'])])]);
        $this->expectException(InvalidBlueprint::class);
        $this->expectExceptionMessage('unknown prerequisite');
        new BlueprintVersion('t', 'v1', 60, 70, 10, [$unknown]);
    }

    public function testMapObjectiveStoresChunksWithoutTouchingOthers(): void
    {
        $blueprint = ContentFixtures::blueprint();
        $blueprint->mapObjective('o1', ['x', 'y', 'x']);

        $this->assertSame(['x', 'y'], $blueprint->objective('o1')->chunkIds);
        $this->assertSame([], $blueprint->objective('o2')->chunkIds);
        $this->assertSame('d1', $blueprint->domainOfObjective('o1')->id);
        $this->assertSame('gh-200@2026-01', $blueprint->id());
    }

    private function draft(): Question
    {
        return Question::draft('q1', 'gh-200', 'gh-200@2026-01', 'd1', 'o1', 'c1', ContentFixtures::version());
    }

    private function published(): Question
    {
        $question = $this->draft();
        $question->recordCritique(new Critique(1, true, [], 'critic', $this->now));
        $question->approve('admin', $this->now);
        $question->publish($this->now);

        return $question;
    }

    private function domain(string $id, float $weight, string $objectiveId, string $conceptId): ExamDomain
    {
        return new ExamDomain($id, $id, $weight, [new ExamObjective($objectiveId, $objectiveId, [new ConceptNode($conceptId, $conceptId)])]);
    }

    private function assertInvalidVersion(callable $factory): void
    {
        try {
            $factory();
            $this->fail('Expected InvalidQuestion.');
        } catch (InvalidQuestion) {
            $this->addToAssertionCount(1);
        }
    }
}
