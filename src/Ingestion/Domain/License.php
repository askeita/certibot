<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

use App\Ingestion\Domain\Exception\LicenseNotAllowed;

/**
 * SPDX license expression of a documentation source (e.g. "CC-BY-4.0", "MIT OR Apache-2.0").
 *
 * Business rule: only permissive licenses may feed the commercial question bank. ShareAlike/copyleft
 * (CC-BY-SA, GPL…) and unknown licenses are refused, because close adaptations would have to be
 * released under the same license.
 */
final readonly class License
{
    private const array PERMISSIVE = [
        'CC-BY-3.0', 'CC-BY-4.0', 'MIT', 'Apache-2.0', 'BSD-2-Clause', 'BSD-3-Clause',
        '0BSD', 'ISC', 'PostgreSQL', 'PSF-2.0', 'Python-2.0', 'Unlicense', 'CC0-1.0',
    ];

    private function __construct(public string $spdx)
    {
    }

    public static function fromSpdx(string $expression): self
    {
        $expression = trim($expression);
        if ('' === $expression || !preg_match('/^[A-Za-z0-9.+\-() ]+$/', $expression)) {
            throw new LicenseNotAllowed(sprintf('Invalid SPDX license expression "%s".', $expression));
        }

        return new self($expression);
    }

    public function isPermissive(): bool
    {
        $expression = trim($this->spdx, '() ');

        if (str_contains($expression, ' OR ')) {
            // The licensee may pick any alternative.
            foreach (explode(' OR ', $expression) as $alternative) {
                if (self::isPermissiveId($alternative)) {
                    return true;
                }
            }

            return false;
        }

        foreach (explode(' AND ', $expression) as $part) {
            if (!self::isPermissiveId($part)) {
                return false;
            }
        }

        return true;
    }

    public function isShareAlike(): bool
    {
        return 1 === preg_match('/(-SA\b|GPL|MPL|EUPL|CC-BY-NC)/i', $this->spdx);
    }

    public function assertIngestable(): void
    {
        if (!$this->isPermissive()) {
            throw new LicenseNotAllowed(sprintf(
                'License "%s" is not on the permissive allow-list%s.',
                $this->spdx,
                $this->isShareAlike() ? ': ShareAlike/copyleft would force the same license on close adaptations in the question bank' : '',
            ));
        }
    }

    private static function isPermissiveId(string $id): bool
    {
        // "CC-BY-3.0+" / "-or-later" only widen the version range of the same permissive license.
        $id = trim($id, '() ');
        $id = preg_replace('/(\+|-or-later|-only)$/', '', $id) ?? $id;

        return in_array($id, self::PERMISSIVE, true);
    }
}
