<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

enum DocFormat: string
{
    case Markdown = 'markdown';
    case Rst = 'rst';
    // Declared so unsupported sources can be catalogued honestly; no chunker exists for them yet.
    case AsciiDoc = 'asciidoc';
    case DocBook = 'docbook';
    case Html = 'html';

    /** @return list<string> */
    public function extensions(): array
    {
        return match ($this) {
            self::Markdown => ['md', 'mdx', 'markdown'],
            self::Rst => ['rst', 'txt'],
            self::AsciiDoc => ['adoc'],
            self::DocBook => ['xml', 'sgml'],
            self::Html => ['html'],
        };
    }
}
