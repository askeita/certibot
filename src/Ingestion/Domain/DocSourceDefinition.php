<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

use App\Ingestion\Domain\Exception\IngestionException;

/**
 * Describes one upstream documentation repository: where it lives, which folders to ingest,
 * how to build canonical URLs, and under which license/attribution the content is reused.
 */
final readonly class DocSourceDefinition
{
    /** @var list<string> */
    public array $paths;

    /**
     * @param list<string> $paths               repo-relative folders to ingest; empty = whole repository
     * @param string       $contentRoot         repo-relative prefix removed when building the canonical URL
     * @param string       $canonicalUrlTemplate must contain "{path}" (file path without root, extension and, unless disabled, index suffix)
     */
    public function __construct(
        public string $slug,
        public string $label,
        public string $repositoryUrl,
        public string $branch,
        array $paths,
        public DocFormat $format,
        public License $license,
        public string $canonicalUrlTemplate,
        public string $attribution,
        public string $contentRoot = '',
        public bool $enabled = true,
        public string $notes = '',
        public bool $stripIndexSuffix = true,
    ) {
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug)) {
            throw new IngestionException(sprintf('Invalid source slug "%s".', $slug));
        }
        // Only transports that cannot execute code (no ext::, no scp-style) are accepted.
        if (!preg_match('#^(https://|file:///)[^\s]+$#', $repositoryUrl)) {
            throw new IngestionException(sprintf('Repository URL of "%s" must use https:// or file:///.', $slug));
        }
        if (!preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]*$#', $branch) || str_contains($branch, '..')) {
            throw new IngestionException(sprintf('Invalid branch "%s" for source "%s".', $branch, $slug));
        }
        if (!str_contains($canonicalUrlTemplate, '{path}')) {
            throw new IngestionException(sprintf('Canonical URL template of "%s" must contain {path}.', $slug));
        }

        foreach ($paths as $path) {
            if ('' === $path || str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
                throw new IngestionException(sprintf('Unsafe path "%s" for source "%s".', $path, $slug));
            }
        }
        $this->paths = $paths;
    }

    public function canonicalUrl(string $filePath, string $anchor): string
    {
        $relative = $filePath;
        $root = trim($this->contentRoot, '/');
        if ('' !== $root && str_starts_with($relative, $root.'/')) {
            $relative = substr($relative, strlen($root) + 1);
        }

        $relative = preg_replace('/\.[A-Za-z0-9]+$/', '', $relative) ?? $relative;
        if ($this->stripIndexSuffix) {
            $relative = preg_replace('#(^|/)_?index$#', '', $relative) ?? $relative;
        }

        $url = str_replace('{path}', trim($relative, '/'), $this->canonicalUrlTemplate);

        return '' === $anchor ? $url : $url.'#'.$anchor;
    }
}
