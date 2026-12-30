<?php

declare(strict_types=1);

namespace App\Tests\Content\Application;

use App\Content\Application\Command\ImportBlueprint;
use App\Content\Application\Handler\CritiqueQuestionDraftHandler;
use App\Content\Application\Handler\GenerateQuestionDraftsHandler;
use App\Content\Application\Handler\ImportBlueprintHandler;
use App\Content\Application\Handler\MapObjectiveToChunksHandler;
use App\Content\Application\Handler\MarkQuestionsStaleHandler;
use App\Content\Application\Handler\ObjectiveMapper;
use App\Content\Application\Handler\QuestionDrafter;
use App\Content\Application\Handler\QuestionReviewHandler;
use App\Content\Application\Handler\ReviseStaleQuestionHandler;
use App\Content\Application\Handler\StartGenerationPipelineHandler;
use App\Content\Application\Message\CritiqueQuestionDraft;
use App\Content\Application\Message\GenerateQuestionDrafts;
use App\Content\Application\Message\MapObjectiveToChunks;
use App\Content\Application\Message\ReviseStaleQuestion;
use App\Content\Application\Message\StartGenerationPipeline;
use App\Content\Application\Port\GeneratedQuestion;
use App\Content\Application\Query\BlueprintQueryService;
use App\Content\Application\Query\PublishedQuestionQueryService;
use App\Content\Domain\BloomLevel;
use App\Content\Domain\Exception\InvalidBlueprint;
use App\Content\Domain\QuestionStatus;
use App\Shared\Domain\Event\DocChunksChanged;
use App\Tests\Content\Support\ContentFixtures;
use App\Tests\Content\Support\FakeChunkProvider;
use App\Tests\Content\Support\FakeQuestionCritic;
use App\Tests\Content\Support\FakeQuestionGenerator;
use App\Tests\Content\Support\InMemoryBlueprintRepository;
use App\Tests\Content\Support\InMemoryQuestionRepository;
use App\Tests\Shared\FrozenClock;
use App\Tests\Shared\RecordingMessageBus;
use App\Tests\Shared\SequentialIdGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class GenerationPipelineTest extends TestCase
{
    private InMemoryBlueprintRepository $blueprints;
    private InMemoryQuestionRepository $questions;
    private FakeChunkProvider $chunks;
    private FakeQuestionGenerator $generator;
    private FakeQuestionCritic $critic;
    private RecordingMessageBus $bus;
    private FrozenClock $clock;
    private SequentialIdGenerator $ids;

    protected function setUp(): void
    {
        $this->blueprints = new InMemoryBlueprintRepository();
        $this->questions = new InMemoryQuestionRepository();
        $this->chunks = FakeChunkProvider::with(ContentFixtures::chunk('chunk-1', 'hash-1'), ContentFixtures::chunk('chunk-2', 'hash-2'));
        $this->generator = new FakeQuestionGenerator();
        $this->critic = new FakeQuestionCritic();
        $this->bus = new RecordingMessageBus();
        $this->clock = new FrozenClock();
        $this->ids = new SequentialIdGenerator();

        (new ImportBlueprintHandler($this->blueprints))(new ImportBlueprint(ContentFixtures::blueprintData()));
    }

    public function testImportIsIdempotentAndKeepsObjectiveMappings(): void
    {
        $blueprint = $this->blueprints->find('gh-200@2026-01');
        $this->assertNotNull($blueprint);
        $blueprint->mapObjective('o1', ['chunk-1']);

        $reimported = (new ImportBlueprintHandler($this->blueprints))(new ImportBlueprint(ContentFixtures::blueprintData()));

        $this->assertSame(['chunk-1'], $reimported->objective('o1')->chunkIds);
        $this->assertSame('gh-200', $this->blueprints->findTrack('gh-200')?->id());
        $this->assertSame(['c1'], $reimported->objective('o1')->concepts[1]->prerequisiteIds);
    }

    public function testMalformedBlueprintIsRefused(): void
    {
        $data = ContentFixtures::blueprintData();
        $data['domains'][0]['weightPercent'] = 10;

        $this->expectException(InvalidBlueprint::class);
        (new ImportBlueprintHandler($this->blueprints))(new ImportBlueprint($data));
    }

    public function testStartOnlyQueuesObjectivesThatStillLackQuestions(): void
    {
        $handler = new StartGenerationPipelineHandler($this->blueprints, $this->questions, $this->bus);

        $this->assertSame(2, $handler(new StartGenerationPipeline('gh-200@2026-01', 2)));
        $queued = $this->bus->ofType(MapObjectiveToChunks::class);
        $this->assertSame(['o1', 'o2'], array_map(static fn (MapObjectiveToChunks $m): string => $m->objectiveId, $queued));
        $this->assertSame(2, $queued[0]->questionsToGenerate);

        $this->runStages('o1', 2);
        $this->bus = new RecordingMessageBus();
        $handler = new StartGenerationPipelineHandler($this->blueprints, $this->questions, $this->bus);

        $this->assertSame(1, $handler(new StartGenerationPipeline('gh-200@2026-01', 2)));
        $this->assertSame('o2', $this->bus->ofType(MapObjectiveToChunks::class)[0]->objectiveId);
    }

    public function testMapGenerateCritiquePromotesToAiVerified(): void
    {
        $this->runStages('o1', 2);

        $this->assertCount(2, $this->questions->questions);
        foreach ($this->questions->questions as $question) {
            $this->assertSame(QuestionStatus::AiVerified, $question->status());
            $this->assertSame('d1', $question->domainId());
            $this->assertSame(['chunk-1'], $question->citedChunkIds());
            $this->assertSame('hash-1', $question->currentVersion()->citations[0]->contentHash);
        }
        $this->assertSame(['chunk-1', 'chunk-2'], $this->blueprints->find('gh-200@2026-01')?->objective('o1')->chunkIds);
    }

    public function testFailedCritiqueLeavesADraftWithIssues(): void
    {
        $this->critic->issues = ['outdated syntax'];
        $this->runStages('o1', 1);

        $question = array_values($this->questions->questions)[0];
        $this->assertSame(QuestionStatus::Draft, $question->status());
        $this->assertSame(['outdated syntax'], $question->critique()?->issues);
    }

    public function testQuestionsCitingUnprovidedChunksAreDropped(): void
    {
        $this->generator->forced = [
            new GeneratedQuestion('c1', 'Invented citation', ContentFixtures::options(), BloomLevel::Apply, ['ghost-chunk'], 'm'),
            new GeneratedQuestion('nope', 'Unknown concept', ContentFixtures::options(), BloomLevel::Apply, ['chunk-1'], 'm'),
            new GeneratedQuestion('c1', 'Valid', ContentFixtures::options(), BloomLevel::Apply, ['chunk-1'], 'm'),
        ];

        $this->runStages('o1', 3);

        $this->assertCount(1, $this->questions->questions);
        $this->assertSame('Valid', array_values($this->questions->questions)[0]->currentVersion()->stem);
    }

    public function testCritiqueMessageIsIdempotent(): void
    {
        $this->runStages('o1', 1);
        $id = array_key_first($this->questions->questions);
        $this->critic->issues = ['would fail now'];

        $this->critiqueHandler()(new CritiqueQuestionDraft($id, 1));

        $this->assertSame(QuestionStatus::AiVerified, $this->questions->questions[$id]->status());
    }

    public function testChangedDocsMakeCitingQuestionsStaleOnlyOnce(): void
    {
        $this->runStages('o1', 2);
        $this->publishAll();
        $handler = new MarkQuestionsStaleHandler($this->questions, $this->clock);
        $event = new DocChunksChanged('github-docs', 'abcdef1234567890', ['chunk-1'], [], $this->clock->now());

        $this->assertSame(2, $handler($event));
        $this->assertSame(0, $handler($event));
        $this->assertSame([], $this->questions->findPublishedByBlueprint('gh-200@2026-01'));
        $this->assertSame(0, $handler(new DocChunksChanged('github-docs', 'abc', ['unrelated'], [], $this->clock->now())));
        $this->assertStringContainsString('abcdef123456', (string) array_values($this->questions->questions)[0]->staleReason());
    }

    public function testStaleQuestionIsRegeneratedFromCurrentDocs(): void
    {
        $this->runStages('o1', 1);
        $this->publishAll();
        $id = array_key_first($this->questions->questions);
        (new MarkQuestionsStaleHandler($this->questions, $this->clock))(new DocChunksChanged('github-docs', 'abc', ['chunk-1'], [], $this->clock->now()));
        $this->chunks->chunks['chunk-1'] = ContentFixtures::chunk('chunk-1', 'hash-new');

        $handler = new ReviseStaleQuestionHandler($this->questions, $this->blueprints, new ObjectiveMapper($this->chunks), $this->drafter(), $this->bus);
        $handler(new ReviseStaleQuestion($id));
        $this->critiqueHandler()($this->bus->ofType(CritiqueQuestionDraft::class)[count($this->bus->ofType(CritiqueQuestionDraft::class)) - 1]);

        $question = $this->questions->questions[$id];
        $this->assertSame(QuestionStatus::AiVerified, $question->status());
        $this->assertCount(2, $question->versions());
        $this->assertSame('hash-1', $question->versions()[0]->citations[0]->contentHash);
        $this->assertSame('hash-new', $question->versions()[1]->citations[0]->contentHash);
    }

    public function testOnlyPublishedQuestionsAreExposedToOtherContexts(): void
    {
        $this->runStages('o1', 2);
        $reader = new PublishedQuestionQueryService($this->questions);
        $this->assertSame([], $reader->publishedByBlueprint('gh-200@2026-01'));

        $ids = array_keys($this->questions->questions);
        $review = new QuestionReviewHandler($this->questions, $this->clock);
        $review->approve($ids[0], 'admin');
        $review->publish($ids[0]);

        $views = $reader->publishedByBlueprint('gh-200@2026-01');
        $this->assertCount(1, $views);
        $this->assertSame('B', $views[0]->correctOptionKey);
        $this->assertSame(1, $views[0]->versionNumber);
        $this->assertNull($reader->findPublished($ids[1]));
    }

    public function testBlueprintReaderExposesWeightsAndConceptGraph(): void
    {
        $view = (new BlueprintQueryService($this->blueprints))->latestForTrack('gh-200');

        $this->assertNotNull($view);
        $this->assertSame([60.0, 40.0], array_map(static fn ($d): float => $d->weightPercent, $view->domains));
        $this->assertSame(['c1'], $view->concepts[1]->prerequisiteIds);
        $this->assertNull((new BlueprintQueryService($this->blueprints))->latestForTrack('unknown'));
    }

    private function runStages(string $objectiveId, int $count): void
    {
        $bus = new RecordingMessageBus();
        (new MapObjectiveToChunksHandler($this->blueprints, new ObjectiveMapper($this->chunks), $bus))(new MapObjectiveToChunks('gh-200@2026-01', $objectiveId, $count));
        $generate = $bus->ofType(GenerateQuestionDrafts::class)[0];

        (new GenerateQuestionDraftsHandler($this->blueprints, $this->questions, $this->chunks, $this->drafter(), $this->ids, $bus))($generate);
        foreach ($bus->ofType(CritiqueQuestionDraft::class) as $critique) {
            $this->critiqueHandler()($critique);
        }
    }

    private function drafter(): QuestionDrafter
    {
        return new QuestionDrafter($this->generator, $this->clock, new NullLogger());
    }

    private function critiqueHandler(): CritiqueQuestionDraftHandler
    {
        return new CritiqueQuestionDraftHandler($this->questions, $this->chunks, $this->critic, $this->clock);
    }

    private function publishAll(): void
    {
        $review = new QuestionReviewHandler($this->questions, $this->clock);
        foreach (array_keys($this->questions->questions) as $id) {
            $review->approve($id, 'admin');
            $review->publish($id);
        }
    }
}
