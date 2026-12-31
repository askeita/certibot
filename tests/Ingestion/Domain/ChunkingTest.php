<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Domain;

use App\Ingestion\Domain\Chunking\FrontmatterParser;
use App\Ingestion\Domain\Chunking\MarkdownChunker;
use App\Ingestion\Domain\Chunking\RstChunker;
use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\License;
use App\Ingestion\Domain\RawDocument;
use PHPUnit\Framework\TestCase;

final class ChunkingTest extends TestCase
{
    public function testFrontmatterScalarsAndListsAreParsedAndNestedMapsIgnored(): void
    {
        $markdown = "---\ntitle: \"Pods\"\nweight: 10\ntags: [a, b]\nversions:\n  fpt: '*'\nlabels:\n  - x\n  - y\n---\nBody";

        [$meta, $body] = FrontmatterParser::parse($markdown);

        self::assertSame(['title' => 'Pods', 'weight' => '10', 'tags' => ['a', 'b'], 'labels' => ['x', 'y']], $meta);
        self::assertSame('Body', $body);
    }

    public function testMarkdownIsSplitPerHeadingWithBreadcrumbAnchorsAndCitationMetadata(): void
    {
        $doc = new RawDocument('content/en/docs/pods.md', <<<'MD'
            ---
            title: Pods
            ---
            Intro paragraph.

            ## Lifecycle

            Pods have a phase.

            ### Phase values {#phase-values}

            Pending, Running.

            ```bash
            # not a heading
            kubectl get pods
            ```

            ## Lifecycle

            Duplicate heading text.

            ## Empty section
            MD);

        $chunks = (new MarkdownChunker())->chunk($doc, $this->source(DocFormat::Markdown), 'abc123', new \DateTimeImmutable('2026-01-01'));

        self::assertSame(['pods', 'lifecycle', 'phase-values', 'lifecycle-1'], array_map(
            static fn (DocChunk $c): string => '' === $c->sectionAnchor() ? 'pods' : $c->sectionAnchor(),
            $chunks,
        ));

        [$intro, , $phase] = $chunks;
        self::assertSame(['Pods'], $intro->headingPath());
        self::assertSame(['Pods', 'Lifecycle', 'Phase values'], $phase->headingPath());
        self::assertStringContainsString('# not a heading', $phase->content());
        self::assertSame(['bash'], $phase->metadata()['code_languages']);
        self::assertSame('https://kubernetes.io/docs/pods/#phase-values', $phase->canonicalUrl());
        self::assertSame('CC-BY-4.0', $phase->licenseSpdx());
        self::assertSame('abc123', $phase->commitSha());
        self::assertSame(DocChunk::identify('kubernetes', 'content/en/docs/pods.md', 'phase-values'), $phase->id());
    }

    public function testContentHashIgnoresLineEndingsAndTrailingWhitespaceOnly(): void
    {
        self::assertSame(DocChunk::hashContent("a  \r\nb\r\n"), DocChunk::hashContent("a\nb"));
        self::assertNotSame(DocChunk::hashContent('a b'), DocChunk::hashContent('a  b'));
    }

    public function testOversizedSectionsAreSplitOnParagraphBoundariesWithoutBreakingCodeFences(): void
    {
        $code = "```\n".str_repeat("line\n\nstill code\n", 5)."```";
        $doc = new RawDocument('big.md', "# Big\n\n".str_repeat('word ', 30)."\n\n".$code."\n\n".str_repeat('tail ', 30));

        $chunks = (new MarkdownChunker(maxChunkChars: 200))->chunk($doc, $this->source(DocFormat::Markdown), 'sha', new \DateTimeImmutable());

        self::assertGreaterThan(1, count($chunks));
        self::assertStringContainsString('--part-2', $chunks[1]->sectionAnchor());
        $fenceCounts = array_map(static fn (DocChunk $c): int => substr_count($c->content(), '```'), $chunks);
        foreach ($fenceCounts as $n) {
            self::assertSame(0, $n % 2, 'a code fence was split across chunks');
        }
    }

    public function testRstHeadingsLevelsLabelsAndCodeBlocks(): void
    {
        $doc = new RawDocument('docs/topics/db.txt', <<<'RST'
            =========
            Databases
            =========

            Intro text.

            .. _connecting:

            Connecting
            ==========

            Use settings.

            .. code-block:: python

                DATABASES = {}

            Pooling
            -------

            Details.
            RST);

        $chunks = (new RstChunker())->chunk($doc, $this->source(DocFormat::Rst), 'sha', new \DateTimeImmutable());

        self::assertSame(['databases', 'connecting', 'pooling'], array_map(static fn (DocChunk $c): string => $c->sectionAnchor(), $chunks));
        self::assertSame(['Databases', 'Connecting', 'Pooling'], $chunks[2]->headingPath());
        self::assertSame(['python'], $chunks[1]->metadata()['code_languages']);
    }

    private function source(DocFormat $format): DocSourceDefinition
    {
        return new DocSourceDefinition(
            'kubernetes',
            'Kubernetes',
            'https://github.com/kubernetes/website.git',
            'main',
            [],
            $format,
            License::fromSpdx('CC-BY-4.0'),
            'https://kubernetes.io/docs/{path}/',
            'Kubernetes Authors',
            'content/en/docs',
        );
    }
}
