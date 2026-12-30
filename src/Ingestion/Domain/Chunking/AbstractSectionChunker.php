<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

use App\Ingestion\Domain\DocChunk;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\RawDocument;

/**
 * Format-independent chunk assembly: dedupes anchors, splits oversized sections on paragraph
 * boundaries, hashes content and resolves canonical URLs. Subclasses only parse their markup.
 */
abstract class AbstractSectionChunker implements DocumentChunker
{
    public function __construct(private readonly int $maxChunkChars = 6000)
    {
    }

    abstract protected function parse(RawDocument $document): ParsedDocument;

    public function chunk(
        RawDocument $document,
        DocSourceDefinition $source,
        string $commitSha,
        \DateTimeImmutable $syncedAt,
    ): array {
        $parsed = $this->parse($document);
        $chunks = [];
        $usedAnchors = [];

        foreach ($parsed->sections as $section) {
            $body = trim($section->body);
            if ('' === $body) {
                continue;
            }

            $baseAnchor = $this->uniqueAnchor($section->anchor, $usedAnchors);
            foreach ($this->split($body) as $index => $part) {
                $anchor = 0 === $index ? $baseAnchor : $baseAnchor.'--part-'.($index + 1);
                $chunks[] = new DocChunk(
                    id: DocChunk::identify($source->slug, $document->path, $anchor),
                    sourceSlug: $source->slug,
                    sourceRepo: $source->repositoryUrl,
                    commitSha: $commitSha,
                    filePath: $document->path,
                    sectionAnchor: $anchor,
                    headingPath: $section->headingPath,
                    title: $section->title,
                    content: $part,
                    contentHash: DocChunk::hashContent($part),
                    canonicalUrl: $source->canonicalUrl($document->path, $anchor),
                    licenseSpdx: $source->license->spdx,
                    attribution: $source->attribution,
                    metadata: [...$parsed->metadata, 'code_languages' => $section->codeLanguages],
                    syncedAt: $syncedAt,
                );
            }
        }

        return $chunks;
    }

    /** @param array<string, int> $used */
    private function uniqueAnchor(string $anchor, array &$used): string
    {
        $count = $used[$anchor] ?? 0;
        $used[$anchor] = $count + 1;

        return 0 === $count ? $anchor : $anchor.'-'.$count;
    }

    /** @return list<string> */
    private function split(string $body): array
    {
        if (mb_strlen($body) <= $this->maxChunkChars) {
            return [$body];
        }

        $parts = [];
        $current = '';
        $inFence = false;
        $paragraph = '';

        $flush = function () use (&$parts, &$current, &$paragraph): void {
            $paragraph = trim($paragraph);
            if ('' === $paragraph) {
                $paragraph = '';

                return;
            }
            if ('' !== $current && mb_strlen($current) + mb_strlen($paragraph) + 2 > $this->maxChunkChars) {
                $parts[] = trim($current);
                $current = '';
            }
            $current .= ('' === $current ? '' : "\n\n").$paragraph;
            $paragraph = '';
        };

        foreach (explode("\n", $body) as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $inFence = !$inFence;
            }
            if (!$inFence && '' === trim($line)) {
                $flush();
                continue;
            }
            $paragraph .= $line."\n";
        }
        $flush();

        if ('' !== trim($current)) {
            $parts[] = trim($current);
        }

        return $parts ?: [$body];
    }
}
