<?php

declare(strict_types=1);

namespace App\Tests\Ingestion\Domain;

use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\Exception\IngestionException;
use App\Ingestion\Domain\Exception\LicenseNotAllowed;
use App\Ingestion\Domain\License;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SourceAndLicenseTest extends TestCase
{
    #[DataProvider('permissive')]
    public function testPermissiveLicensesAreIngestable(string $spdx): void
    {
        License::fromSpdx($spdx)->assertIngestable();
        $this->addToAssertionCount(1);
    }

    /** @return iterable<string, array{string}> */
    public static function permissive(): iterable
    {
        foreach (['CC-BY-4.0', 'MIT', 'Apache-2.0', 'BSD-3-Clause', 'PSF-2.0', 'PostgreSQL', 'CC-BY-3.0+', 'MIT OR Apache-2.0', 'GPL-3.0-only OR MIT'] as $spdx) {
            yield $spdx => [$spdx];
        }
    }

    #[DataProvider('refused')]
    public function testShareAlikeCopyleftAndUnknownLicensesAreRefused(string $spdx): void
    {
        $this->expectException(LicenseNotAllowed::class);

        License::fromSpdx($spdx)->assertIngestable();
    }

    /** @return iterable<string, array{string}> */
    public static function refused(): iterable
    {
        foreach (['CC-BY-SA-4.0', 'CC-BY-NC-4.0', 'GPL-3.0-only', 'MPL-2.0', 'LicenseRef-Proprietary', 'MIT AND GPL-2.0-only', 'CC-BY-SA-3.0 OR GPL-2.0-only'] as $spdx) {
            yield $spdx => [$spdx];
        }
    }

    public function testMalformedSpdxIsRejected(): void
    {
        $this->expectException(LicenseNotAllowed::class);

        License::fromSpdx('MIT; rm -rf /');
    }

    public function testCanonicalUrlStripsRootExtensionAndIndexSuffix(): void
    {
        $source = $this->source(contentRoot: 'content/en/docs');

        self::assertSame(
            'https://kubernetes.io/docs/concepts/workloads/pods/#pod-phase',
            $source->canonicalUrl('content/en/docs/concepts/workloads/pods/_index.md', 'pod-phase'),
        );
        self::assertSame(
            'https://kubernetes.io/docs/concepts/overview/',
            $source->canonicalUrl('content/en/docs/concepts/overview.md', ''),
        );
    }

    public function testIndexSuffixCanBeKeptForSphinxSites(): void
    {
        $source = $this->source(contentRoot: 'Doc', template: 'https://docs.python.org/3/{path}.html', stripIndex: false);

        self::assertSame('https://docs.python.org/3/library/index.html#top', $source->canonicalUrl('Doc/library/index.rst', 'top'));
    }

    /** @param array<string, mixed> $override */
    #[DataProvider('unsafeDefinitions')]
    public function testUnsafeDefinitionsAreRejected(array $override): void
    {
        $this->expectException(IngestionException::class);

        $this->source(...$override);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function unsafeDefinitions(): iterable
    {
        yield 'ext transport' => [['url' => 'ext::sh -c touch% /tmp/pwned']];
        yield 'scp style' => [['url' => 'git@github.com:kubernetes/website.git']];
        yield 'option-like branch' => [['branch' => '--upload-pack=evil']];
        yield 'path traversal' => [['paths' => ['../etc']]];
        yield 'absolute path' => [['paths' => ['/etc']]];
        yield 'bad slug' => [['slug' => '../x']];
        yield 'template without path' => [['template' => 'https://example.org/static']];
    }

    private function source(
        string $slug = 'kubernetes',
        string $url = 'https://github.com/kubernetes/website.git',
        string $branch = 'main',
        array $paths = ['content/en/docs'],
        string $contentRoot = '',
        string $template = 'https://kubernetes.io/docs/{path}/',
        bool $stripIndex = true,
    ): DocSourceDefinition {
        return new DocSourceDefinition(
            slug: $slug,
            label: 'Kubernetes',
            repositoryUrl: $url,
            branch: $branch,
            paths: $paths,
            format: DocFormat::Markdown,
            license: License::fromSpdx('CC-BY-4.0'),
            canonicalUrlTemplate: $template,
            attribution: 'Kubernetes Authors',
            contentRoot: $contentRoot,
            stripIndexSuffix: $stripIndex,
        );
    }
}
