<?php

declare(strict_types=1);

namespace App\Tests\Content\Infrastructure;

use App\Content\Domain\Critique;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Question;
use App\Content\Domain\Repository\BlueprintRepository;
use App\Content\Domain\Repository\QuestionRepository;
use App\Tests\Content\Support\ContentFixtures;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Needs a reachable MongoDB; it uses (and drops) its own database, and is skipped otherwise. */
final class MongoPersistenceTest extends KernelTestCase
{
    private const DATABASE = 'certibot_content_integration';

    private DocumentManager $documentManager;
    private QuestionRepository $questions;
    private BlueprintRepository $blueprints;

    protected function setUp(): void
    {
        $_ENV['MONGODB_DB'] = $_SERVER['MONGODB_DB'] = self::DATABASE;
        self::bootKernel();

        $this->documentManager = self::getContainer()->get(DocumentManager::class);
        try {
            $this->documentManager->getClient()->selectDatabase(self::DATABASE)->command(['ping' => 1]);
        } catch (\Throwable $e) {
            self::markTestSkipped('MongoDB is not reachable: '.$e->getMessage());
        }

        $this->questions = self::getContainer()->get(QuestionRepository::class);
        $this->blueprints = self::getContainer()->get(BlueprintRepository::class);
    }

    protected function tearDown(): void
    {
        if (isset($this->documentManager)) {
            $this->documentManager->getClient()->dropDatabase(self::DATABASE);
        }
        parent::tearDown();
    }

    public function testQuestionRoundTripsWithVersionsCritiqueAndStatus(): void
    {
        $at = new \DateTimeImmutable('2026-02-01 10:00:00');
        $question = Question::draft('q1', 'gh-200', 'gh-200@2026-01', 'd1', 'o1', 'c1', ContentFixtures::version(1, 'chunk-1', 'h1'));
        $question->recordCritique(new Critique(1, true, [], 'critic', $at));
        $this->questions->save($question);
        $this->documentManager->clear();

        $loaded = $this->questions->find('q1');

        self::assertNotNull($loaded);
        self::assertSame(QuestionStatus::AiVerified, $loaded->status());
        self::assertSame(['chunk-1'], $loaded->currentVersion()->citedChunkIds());
        self::assertTrue($loaded->critique()?->passed);
        self::assertSame(1, $this->questions->countForObjective('gh-200@2026-01', 'o1'));
        self::assertCount(1, $this->questions->findByStatus(QuestionStatus::AiVerified));
    }

    public function testRevisionAndStalenessArePersisted(): void
    {
        $at = new \DateTimeImmutable('2026-02-01 10:00:00');
        $question = Question::draft('q2', 'gh-200', 'gh-200@2026-01', 'd1', 'o1', 'c1', ContentFixtures::version(1, 'chunk-9', 'h1'));
        $question->recordCritique(new Critique(1, true, [], 'critic', $at));
        $question->approve('admin', $at);
        $question->publish($at);
        $this->questions->save($question);
        $this->documentManager->clear();

        self::assertCount(1, $this->questions->findActiveCitingChunks(['chunk-9']));
        self::assertCount(1, $this->questions->findPublishedByBlueprint('gh-200@2026-01'));

        $stale = $this->questions->find('q2');
        $stale->markStale('upstream changed', $at);
        $stale->revise(ContentFixtures::version(2, 'chunk-9', 'h2'));
        $this->questions->save($stale);
        $this->documentManager->clear();

        $reloaded = $this->questions->find('q2');
        self::assertNotNull($reloaded);
        self::assertCount(2, $reloaded->versions());
        self::assertSame(QuestionStatus::Draft, $reloaded->status());
        self::assertSame([], $this->questions->findPublishedByBlueprint('gh-200@2026-01'));
    }

    public function testBlueprintRoundTripsAndReimportKeepsObjectiveMapping(): void
    {
        $blueprint = ContentFixtures::blueprint();
        $blueprint->mapObjective('o1', ['chunk-1']);
        $this->blueprints->save($blueprint);
        $this->documentManager->clear();

        $loaded = $this->blueprints->find($blueprint->id());
        self::assertNotNull($loaded);
        self::assertCount(2, $loaded->objectives());

        $loaded->redefineFrom(ContentFixtures::blueprint());
        $this->blueprints->save($loaded);
        $this->documentManager->clear();

        self::assertSame(['chunk-1'], $this->blueprints->find($blueprint->id())?->objective('o1')->chunkIds);
    }
}
