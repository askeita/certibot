<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Chunking;

/**
 * Deliberately small YAML-frontmatter reader (pure PHP, no vendor): keeps top-level scalars and
 * simple lists (inline "[a, b]" or "- a"), and ignores nested structures. Enough for title,
 * description, weight, tags and content_type across Hugo/Docusaurus/GitHub Docs sources.
 */
final class FrontmatterParser
{
    /** @return array{0: array<string, mixed>, 1: string} metadata and the body without frontmatter */
    public static function parse(string $markdown): array
    {
        $markdown = ltrim($markdown, "\u{FEFF}");
        if (!preg_match('/\A---[ \t]*\r?\n(.*?)\r?\n---[ \t]*(?:\r?\n|\z)/s', $markdown, $match)) {
            return [[], $markdown];
        }

        $metadata = [];
        $lists = [];
        $currentList = null;
        foreach (preg_split('/\r?\n/', $match[1]) ?: [] as $line) {
            if (null !== $currentList && preg_match('/^\s+-\s+(.*)$/', $line, $item)) {
                $lists[$currentList][] = self::scalar($item[1]);
                continue;
            }
            $currentList = null;

            if (!preg_match('/^([A-Za-z_][\w-]*):\s*(.*)$/', $line, $pair)) {
                continue;
            }
            [, $key, $value] = $pair;
            $value = trim($value);

            if ('' === $value) {
                $currentList = $key;
                $lists[$key] = [];
            } elseif (str_starts_with($value, '[') && str_ends_with($value, ']')) {
                $inner = trim(substr($value, 1, -1));
                $lists[$key] = '' === $inner ? [] : array_map(self::scalar(...), explode(',', $inner));
            } elseif (!in_array($value, ['|', '>', '|-', '>-'], true)) {
                $metadata[$key] = self::scalar($value);
            }
        }

        // Keys opened as lists but never filled were nested maps: drop them.
        foreach ($lists as $key => $items) {
            if ([] !== $items) {
                $metadata[$key] = $items;
            }
        }

        return [$metadata, substr($markdown, strlen($match[0]))];
    }

    private static function scalar(string $value): string
    {
        return trim(trim($value), '"\'');
    }
}
