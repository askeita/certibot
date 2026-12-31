<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

/**
 * Atomic, citable piece of upstream documentation (one heading section).
 *
 * The id is stable across commits (source + file + anchor) so questions can keep pointing at the
 * same chunk; content_hash is what changes when upstream edits the text.
 * commit_sha is the upstream commit at which this content was last observed to change.
 */
final class DocChunk
{
    /**
     * @param list<string>         $headingPath
     * @param array<string, mixed> $metadata    frontmatter + code languages
     */
    public function __construct(
        private string $id,
        private string $sourceSlug,
        private string $sourceRepo,
        private string $commitSha,
        private string $filePath,
        private string $sectionAnchor,
        private array $headingPath,
        private string $title,
        private string $content,
        private string $contentHash,
        private string $canonicalUrl,
        private string $licenseSpdx,
        private string $attribution,
        private array $metadata,
        private \DateTimeImmutable $syncedAt,
    ) {
    }

    public static function identify(string $sourceSlug, string $filePath, string $anchor): string
    {
        return hash('sha1', $sourceSlug."\0".$filePath."\0".$anchor);
    }

    public static function hashContent(string $content): string
    {
        $normalized = preg_replace("/[ \t]+(?=\n)/", '', str_replace(["\r\n", "\r"], "\n", $content)) ?? $content;

        return hash('sha256', trim($normalized));
    }

    public function id(): string
    {
        return $this->id;
    }

    public function sourceSlug(): string
    {
        return $this->sourceSlug;
    }

    public function sourceRepo(): string
    {
        return $this->sourceRepo;
    }

    public function commitSha(): string
    {
        return $this->commitSha;
    }

    public function filePath(): string
    {
        return $this->filePath;
    }

    public function sectionAnchor(): string
    {
        return $this->sectionAnchor;
    }

    /** @return list<string> */
    public function headingPath(): array
    {
        return $this->headingPath;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function contentHash(): string
    {
        return $this->contentHash;
    }

    public function canonicalUrl(): string
    {
        return $this->canonicalUrl;
    }

    public function licenseSpdx(): string
    {
        return $this->licenseSpdx;
    }

    public function attribution(): string
    {
        return $this->attribution;
    }

    /** @return array<string, mixed> */
    public function metadata(): array
    {
        return $this->metadata;
    }

    public function syncedAt(): \DateTimeImmutable
    {
        return $this->syncedAt;
    }
}
