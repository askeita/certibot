<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\RawDocument;

final class MarkdownChunker extends AbstractSectionChunker
{
    public function supports(DocFormat $format): bool
    {
        return DocFormat::Markdown === $format;
    }

    protected function parse(RawDocument $document): ParsedDocument
    {
        [$metadata, $body] = FrontmatterParser::parse($document->content);

        $fallbackTitle = is_string($metadata['title'] ?? null)
            ? $metadata['title']
            : pathinfo($document->path, PATHINFO_FILENAME);

        $sections = [];
        $path = isset($metadata['title']) ? [$fallbackTitle] : [];
        $title = $fallbackTitle;
        $anchor = '';
        $buffer = [];
        $languages = [];
        $fence = null;
        $explicitPath = [$fallbackTitle];

        $close = function () use (&$sections, &$title, &$anchor, &$buffer, &$languages, &$explicitPath): void {
            $sections[] = new Section($title, $anchor, $explicitPath, implode("\n", $buffer), array_values(array_unique($languages)));
            $buffer = [];
            $languages = [];
        };

        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            if (preg_match('/^\s{0,3}(`{3,}|~{3,})\s*([\w+#.-]*)/', $line, $fenceMatch)) {
                if (null === $fence) {
                    $fence = $fenceMatch[1][0];
                    if ('' !== $fenceMatch[2]) {
                        $languages[] = strtolower($fenceMatch[2]);
                    }
                } elseif ($fence === $fenceMatch[1][0] && '' === $fenceMatch[2]) {
                    $fence = null;
                }
                $buffer[] = $line;
                continue;
            }

            if (null === $fence && preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $heading)) {
                $close();

                $level = strlen($heading[1]);
                $text = $heading[2];
                $anchor = null;
                if (preg_match('/\s*\{#([\w.:-]+)\}\s*$/', $text, $custom)) {
                    $anchor = $custom[1];
                    $text = trim(substr($text, 0, -strlen($custom[0])));
                }
                $title = $text;
                $anchor ??= Slugger::anchor($text);

                $path = array_slice($path, 0, $level - 1, true);
                $path[$level - 1] = $text;
                $explicitPath = array_values(array_filter($path, static fn (string $p): bool => '' !== $p));
                continue;
            }

            $buffer[] = $line;
        }
        $close();

        return new ParsedDocument($metadata, $sections);
    }
}
