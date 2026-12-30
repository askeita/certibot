<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

final class Slugger
{
    /** GitHub-style heading anchor (also what Hugo/Docusaurus/MkDocs produce for ASCII headings). */
    public static function anchor(string $heading): string
    {
        $text = mb_strtolower(trim(preg_replace('/`|\*|_{1,2}|\[|\]\([^)]*\)/', '', $heading) ?? $heading));
        $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', '-', $text) ?? $text;

        return trim($text, '-');
    }

    /** Docutils/Sphinx id normalisation. */
    public static function rstId(string $heading): string
    {
        $text = mb_strtolower($heading);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? $text;

        return trim($text, '-');
    }
}
