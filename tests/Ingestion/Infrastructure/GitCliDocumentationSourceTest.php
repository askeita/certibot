<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Infrastructure;

use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\License;
use App\Ingestion\Domain\RawDocument;
use App\Ingestion\Infrastructure\Git\GitCliDocumentationSource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/** Runs the real git binary against a throw-away local repository (no network). */
final class GitCliDocumentationSourceTest extends TestCase
{
    private string $root;
    private string $upstream;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/certibot-git-'.bin2hex(random_bytes(4));
        $this->upstream = $this->root.'/upstream';
        (new Filesystem())->mkdir([$this->upstream.'/docs/sub', $this->upstream.'/other']);

        file_put_contents($this->upstream.'/docs/a.md', "# A\n\nalpha");
        file_put_contents($this->upstream.'/docs/sub/b.md', "# B\n\nbeta");
        file_put_contents($this->upstream.'/docs/skip.png', 'binary');
        file_put_contents($this->upstream.'/other/c.md', "# C\n\nnot ingested");
        $this->git($this->upstream, 'init', '-q', '-b', 'main');
        $this->commit('first');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
    }

    public function testClonesOnlyConfiguredFoldersThenFastForwardsOnNextSync(): void
    {
        $adapter = new GitCliDocumentationSource($this->root.'/workspace');
        $source = $this->source(['docs']);

        $first = $adapter->fetch($source);
        $paths = $this->paths($first->documents);

        self::assertSame(['docs/a.md', 'docs/sub/b.md'], $paths);
        self::assertSame(40, strlen($first->commitSha));

        file_put_contents($this->upstream.'/docs/a.md', "# A\n\nalpha v2");
        $this->commit('second');

        $second = $adapter->fetch($source);
        $contents = [];
        foreach ($second->documents as $doc) {
            $contents[$doc->path] = $doc->content;
        }

        self::assertNotSame($first->commitSha, $second->commitSha);
        self::assertSame("# A\n\nalpha v2", $contents['docs/a.md']);
    }

    public function testEmptyPathListIngestsWholeRepositoryWithoutGitMetadata(): void
    {
        $snapshot = (new GitCliDocumentationSource($this->root.'/workspace'))->fetch($this->source([]));

        self::assertSame(['docs/a.md', 'docs/sub/b.md', 'other/c.md'], $this->paths($snapshot->documents));
    }

    /**
     * @param iterable<RawDocument> $documents
     *
     * @return list<string>
     */
    private function paths(iterable $documents): array
    {
        $paths = array_map(static fn (RawDocument $d): string => $d->path, [...$documents]);
        sort($paths);

        return $paths;
    }

    /** @param list<string> $paths */
    private function source(array $paths): DocSourceDefinition
    {
        return new DocSourceDefinition(
            'local', 'Local', 'file://'.$this->upstream, 'main', $paths, DocFormat::Markdown,
            License::fromSpdx('MIT'), 'https://example.org/{path}', 'attr',
        );
    }

    private function commit(string $message): void
    {
        $this->git($this->upstream, 'add', '-A');
        $this->git($this->upstream, '-c', 'user.name=t', '-c', 'user.email=t@example.org', 'commit', '-q', '-m', $message);
    }

    private function git(string $cwd, string ...$args): void
    {
        (new Process(['git', ...$args], $cwd))->mustRun();
    }
}
