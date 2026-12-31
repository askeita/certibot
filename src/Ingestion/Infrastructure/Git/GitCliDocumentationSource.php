<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Git;

use App\Ingestion\Application\Port\DocumentationSnapshot;
use App\Ingestion\Application\Port\DocumentationSourcePort;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\RawDocument;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Shallow, sparse, blob-filtered Git sync: first run clones only the configured folders at depth 1,
 * later runs just fetch the branch tip. One generic adapter serves every Git-hosted docs repo;
 * per-repo differences (paths, URL template, license) are configuration, not classes.
 */
final class GitCliDocumentationSource implements DocumentationSourcePort
{
    private const int MAX_FILE_BYTES = 2_000_000;
    private const int GIT_TIMEOUT_SECONDS = 900;

    public function __construct(private readonly string $workspaceDir)
    {
    }

    public function fetch(DocSourceDefinition $source): DocumentationSnapshot
    {
        $directory = $this->workspaceDir.'/'.$source->slug;

        if (is_dir($directory.'/.git')) {
            $this->update($source, $directory);
        } else {
            (new Filesystem())->mkdir($this->workspaceDir);
            $this->clone($source, $directory);
        }

        $commitSha = trim($this->git($directory, 'rev-parse', 'HEAD'));

        return new DocumentationSnapshot($commitSha, $this->documents($source, $directory));
    }

    private function clone(DocSourceDefinition $source, string $directory): void
    {
        $args = ['clone', '--depth=1', '--single-branch', '--branch='.$source->branch, '--filter=blob:none'];
        if ([] !== $source->paths) {
            $args[] = '--sparse';
        }
        array_push($args, '--', $source->repositoryUrl, $directory);

        $this->git($this->workspaceDir, ...$args);
        $this->applySparsePaths($source, $directory);
    }

    private function update(DocSourceDefinition $source, string $directory): void
    {
        $this->git($directory, 'remote', 'set-url', 'origin', $source->repositoryUrl);
        $this->git($directory, 'fetch', '--depth=1', 'origin', $source->branch);
        $this->applySparsePaths($source, $directory);
        $this->git($directory, 'reset', '--hard', 'FETCH_HEAD');
    }

    private function applySparsePaths(DocSourceDefinition $source, string $directory): void
    {
        if ([] !== $source->paths) {
            $this->git($directory, 'sparse-checkout', 'set', '--', ...$source->paths);
        }
    }

    /** @return \Generator<RawDocument> */
    private function documents(DocSourceDefinition $source, string $directory): \Generator
    {
        $extensions = $source->format->extensions();
        $roots = [] === $source->paths ? [''] : $source->paths;
        $directory = rtrim($directory, '/');

        foreach ($roots as $root) {
            $start = '' === $root ? $directory : $directory.'/'.$root;
            if (!is_dir($start)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveCallbackFilterIterator(
                    new \RecursiveDirectoryIterator($start, \FilesystemIterator::SKIP_DOTS),
                    static fn (\SplFileInfo $file): bool => '.git' !== $file->getFilename() && !$file->isLink(),
                ),
            );

            /** @var \SplFileInfo $file */
            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), $extensions, true)) {
                    continue;
                }
                if ($file->getSize() > self::MAX_FILE_BYTES) {
                    continue;
                }

                $content = file_get_contents($file->getPathname());
                if (false === $content) {
                    continue;
                }

                yield new RawDocument(substr($file->getPathname(), strlen($directory) + 1), $content);
            }
        }
    }

    private function git(string $cwd, string ...$args): string
    {
        $process = new Process(
            ['git', '-c', 'protocol.ext.allow=never', '-c', 'core.hooksPath=/dev/null', ...$args],
            $cwd,
            ['GIT_TERMINAL_PROMPT' => '0'],
            null,
            self::GIT_TIMEOUT_SECONDS,
        );
        $process->mustRun();

        return $process->getOutput();
    }
}
