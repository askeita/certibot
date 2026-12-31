<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\RawDocument;

/** reStructuredText sections (Sphinx / Docutils): heading levels follow order of first appearance of each adornment. */
final class RstChunker extends AbstractSectionChunker
{
    public function supports(DocFormat $format): bool
    {
        return DocFormat::Rst === $format;
    }

    protected function parse(RawDocument $document): ParsedDocument
    {
        $lines = preg_split('/\r?\n/', $document->content) ?: [];
        $fallbackTitle = pathinfo($document->path, PATHINFO_FILENAME);

        $levels = [];
        $path = [];
        $sections = [];
        $title = $fallbackTitle;
        $anchor = '';
        $headingPath = [$fallbackTitle];
        $buffer = [];
        $languages = [];
        $pendingLabel = null;

        $close = function () use (&$sections, &$title, &$anchor, &$headingPath, &$buffer, &$languages): void {
            $sections[] = new Section($title, $anchor, $headingPath, implode("\n", $buffer), array_values(array_unique($languages)));
            $buffer = [];
            $languages = [];
        };

        $count = count($lines);
        for ($i = 0; $i < $count; ++$i) {
            $line = $lines[$i];

            if (preg_match('/^\.\.\s+_([^:]+):\s*$/', $line, $label)) {
                $pendingLabel = Slugger::rstId($label[1]);
                $buffer[] = $line;
                continue;
            }
            if (preg_match('/^\.\.\s+(?:code-block|sourcecode|code)::\s*([\w+#-]+)/', $line, $lang)) {
                $languages[] = strtolower($lang[1]);
            }

            $heading = $this->headingAt($lines, $i);
            if (null === $heading) {
                if ('' !== trim($line)) {
                    $pendingLabel = null;
                }
                $buffer[] = $line;
                continue;
            }

            [$text, $adornment, $consumed] = $heading;
            $close();

            $level = array_search($adornment, $levels, true);
            if (false === $level) {
                $levels[] = $adornment;
                $level = count($levels) - 1;
            }
            $path = array_slice($path, 0, $level, true);
            $path[$level] = $text;

            $title = $text;
            $anchor = $pendingLabel ?? Slugger::rstId($text);
            $pendingLabel = null;
            $headingPath = array_values($path);
            $i += $consumed - 1;
        }
        $close();

        return new ParsedDocument([], $sections);
    }

    /**
     * @param list<string> $lines
     *
     * @return array{0: string, 1: string, 2: int}|null text, adornment key, lines consumed
     */
    private function headingAt(array $lines, int $i): ?array
    {
        $line = $lines[$i];
        $next = $lines[$i + 1] ?? null;
        if (null === $next || '' === trim($line) || preg_match('/^\s/', $line)) {
            return null;
        }

        // Over+underlined title.
        if (self::isAdornment($line) && '' !== trim($next) && !self::isAdornment($next)) {
            $under = $lines[$i + 2] ?? '';
            if (self::isAdornment($under) && $under[0] === $line[0] && strlen(rtrim($under)) >= strlen(rtrim($next))) {
                return [trim($next), 'o'.$line[0], 3];
            }

            return null;
        }

        if (self::isAdornment($next) && !self::isAdornment($line) && strlen(rtrim($next)) >= mb_strlen(rtrim($line))) {
            return [trim($line), 'u'.$next[0], 2];
        }

        return null;
    }

    private static function isAdornment(string $line): bool
    {
        $line = rtrim($line);

        return strlen($line) >= 3 && 1 === preg_match('/^([!-\/:-@\[-`{-~])\1+$/', $line);
    }
}
