<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Config;

use App\Ingestion\Application\Port\DocSourceCatalog;
use App\Ingestion\Domain\DocFormat;
use App\Ingestion\Domain\DocSourceDefinition;
use App\Ingestion\Domain\Exception\UnknownDocSource;
use App\Ingestion\Domain\License;

/** Builds the source catalog from the `ingestion.sources` container parameter (config/services/ingestion_sources.yaml). */
final class ParameterDocSourceCatalog implements DocSourceCatalog
{
    /** @var array<string, DocSourceDefinition> */
    private array $sources = [];

    /** @param array<string, array<string, mixed>> $definitions */
    public function __construct(array $definitions)
    {
        foreach ($definitions as $slug => $d) {
            $this->sources[(string) $slug] = new DocSourceDefinition(
                slug: (string) $slug,
                label: (string) $d['label'],
                repositoryUrl: (string) $d['repository'],
                branch: (string) ($d['branch'] ?? 'main'),
                paths: array_values(array_map('strval', (array) ($d['paths'] ?? []))),
                format: DocFormat::from((string) ($d['format'] ?? 'markdown')),
                license: License::fromSpdx((string) $d['license']),
                canonicalUrlTemplate: (string) $d['url_template'],
                attribution: (string) $d['attribution'],
                contentRoot: (string) ($d['content_root'] ?? ''),
                enabled: (bool) ($d['enabled'] ?? true),
                notes: (string) ($d['notes'] ?? ''),
                stripIndexSuffix: (bool) ($d['strip_index'] ?? true),
            );
        }
    }

    public function get(string $slug): DocSourceDefinition
    {
        return $this->sources[$slug] ?? throw new UnknownDocSource(sprintf(
            'Unknown documentation source "%s". Available: %s',
            $slug,
            implode(', ', array_keys($this->sources)),
        ));
    }

    public function all(): array
    {
        return $this->sources;
    }
}
