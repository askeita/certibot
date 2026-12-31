<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Application;

use App\Ingestion\Application\Command\SyncDocumentation;
use App\Ingestion\Application\Handler\SyncDocumentationHandler;
use App\Ingestion\Application\Port\DocSourceCatalog;
use App\Ingestion\Application\Port\DocumentationSnapshot;
use App\Ingestion\Application\Port\DocumentationSourcePort;
use App\Ingestion\Domain\Chunking\MarkdownChunker;
use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\Exception\EmptySnapshot;
use App\Ingestion\Domain\Exception\LicenseNotAllowed;
use App\Ingestion\Domain\Exception\SourceDisabled;
use App\Ingestion\Domain\Exception\UnknownDocSource;
use App\Ingestion\Domain\License;
use App\Ingestion\Domain\RawDocument;
use App\Shared\Domain\Event\DocChunksChanged;
use App\Tests\Ingestion\Support\InMemoryDocChunkRepository;
use App\Tests\Shared\FrozenClock;
use App\Tests\Shared\RecordingMessageBus;
use PHPUnit\Framework\TestCase;

final class SyncDocumentationHandlerTest extends TestCase
{
    private InMemoryDocChunkRepository $chunks;
    private RecordingMessageBus $bus;

    /** @var list<RawDocument> */
    private array $upstream = [];
    private string $commit = 'c1';

    protected function setUp(): void
    {
        $this->chunks = new InMemoryDocChunkRepository();
        $this->bus = new RecordingMessageBus();
    }

    public function testFirstSyncStoresChunksWithoutRaisingStaleness(): void
    {
        $this->upstream = [new RawDocument('docs/pods.md', "# Pods\n\nA\n\n## Phase\n\nB")];

        $report = $this->handler($this->source())(new SyncDocumentation('k8s'));

        self::assertSame([2, 0, 0, 0], [$report->added, $report->changed, $report->unchanged, $report->removed]);
        self::assertCount(2, $this->chunks->chunks);
        self::assertSame([], $this->bus->ofType(DocChunksChanged::class));
    }

    public function testResyncDetectsEditedAndDeletedChunksViaContentHashAndPublishesThemBeforeWriting(): void
    {
        $handler = $this->handler($this->source());
        $this->upstream = [new RawDocument('docs/pods.md', "# Pods\n\nA\n\n## Phase\n\nB\n\n## Gone\n\nC")];
        $handler(new SyncDocumentation('k8s'));
        $phaseId = DocChunk::identify('k8s', 'docs/pods.md', 'phase');
        $goneId = DocChunk::identify('k8s', 'docs/pods.md', 'gone');

        $this->commit = 'c2';
        $this->upstream = [new RawDocument('docs/pods.md', "# Pods\n\nA\n\n## Phase\n\nB (rewritten)\n\n## New\n\nD")];
        $report = $handler(new SyncDocumentation('k8s'));

        self::assertSame([1, 1, 1, 1], [$report->added, $report->changed, $report->unchanged, $report->removed]);

        $events = $this->bus->ofType(DocChunksChanged::class);
        self::assertSame([$phaseId], $events[0]->changedChunkIds);
        self::assertSame([$goneId], $events[1]->removedChunkIds);
        self::assertSame('c2', $events[0]->commitSha);
        self::assertSame('B (rewritten)', $this->chunks->chunks[$phaseId]->content());
        self::assertArrayNotHasKey($goneId, $this->chunks->chunks);
    }

    public function testIdenticalResyncIsANoOp(): void
    {
        $handler = $this->handler($this->source());
        $this->upstream = [new RawDocument('docs/pods.md', "# Pods\n\nA")];
        $handler(new SyncDocumentation('k8s'));

        $report = $handler(new SyncDocumentation('k8s'));

        self::assertSame([0, 0, 1, 0], [$report->added, $report->changed, $report->unchanged, $report->removed]);
        self::assertSame([], $this->bus->messages);
    }

    public function testEmptySnapshotNeverWipesExistingChunks(): void
    {
        $handler = $this->handler($this->source());
        $this->upstream = [new RawDocument('docs/pods.md', "# Pods\n\nA")];
        $handler(new SyncDocumentation('k8s'));

        $this->upstream = [];

        try {
            $handler(new SyncDocumentation('k8s'));
            self::fail('Expected EmptySnapshot');
        } catch (EmptySnapshot) {
            self::assertCount(1, $this->chunks->chunks);
            self::assertSame([], $this->bus->messages);
        }
    }

    public function testShareAlikeSourceIsRefusedBeforeAnythingIsFetched(): void
    {
        $this->expectException(LicenseNotAllowed::class);

        $this->handler($this->source(license: 'CC-BY-SA-4.0'))(new SyncDocumentation('k8s'));
    }

    public function testDisabledAndUnknownSourcesAreRejected(): void
    {
        $handler = $this->handler($this->source(enabled: false));

        try {
            $handler(new SyncDocumentation('k8s'));
            self::fail('Expected SourceDisabled');
        } catch (SourceDisabled) {
        }

        $this->expectException(UnknownDocSource::class);
        $handler(new SyncDocumentation('nope'));
    }

    private function source(string $license = 'CC-BY-4.0', bool $enabled = true): DocSourceDefinition
    {
        return new DocSourceDefinition(
            'k8s', 'K8s', 'https://github.com/kubernetes/website.git', 'main', [], DocFormat::Markdown,
            License::fromSpdx($license), 'https://kubernetes.io/docs/{path}/', 'attr', 'docs', $enabled,
        );
    }

    private function handler(DocSourceDefinition $source): SyncDocumentationHandler
    {
        $catalog = new class($source) implements DocSourceCatalog {
            public function __construct(private readonly DocSourceDefinition $source)
            {
            }

            public function get(string $slug): DocSourceDefinition
            {
                return $slug === $this->source->slug ? $this->source : throw new UnknownDocSource($slug);
            }

            public function all(): array
            {
                return [$this->source->slug => $this->source];
            }
        };

        $git = new class($this) implements DocumentationSourcePort {
            public function __construct(private readonly SyncDocumentationHandlerTest $test)
            {
            }

            public function fetch(DocSourceDefinition $source): DocumentationSnapshot
            {
                return $this->test->snapshot();
            }
        };

        return new SyncDocumentationHandler($catalog, $git, [new MarkdownChunker()], $this->chunks, $this->bus, new FrozenClock());
    }

    public function snapshot(): DocumentationSnapshot
    {
        return new DocumentationSnapshot($this->commit, $this->upstream);
    }
}
