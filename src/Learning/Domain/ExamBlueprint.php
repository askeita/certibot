<?php

declare(strict_types=1);

namespace App\Learning\Domain;

use App\Learning\Domain\Exception\InvalidExamBlueprint;

/** Exam rules of a track, pinned to one immutable blueprint version. */
final readonly class ExamBlueprint
{
    /** @param list<ExamDomainWeight> $domains */
    public function __construct(
        public string $trackId,
        public string $blueprintVersionId,
        public int $durationMinutes,
        public float $passThresholdPercent,
        public int $questionCount,
        public array $domains,
    ) {
        if ($durationMinutes <= 0 || $questionCount <= 0) {
            throw new InvalidExamBlueprint('Duration and question count must be positive.');
        }
        if ($passThresholdPercent <= 0.0 || $passThresholdPercent > 100.0) {
            throw new InvalidExamBlueprint('Pass threshold must be in ]0, 100].');
        }
        if ([] === $domains) {
            throw new InvalidExamBlueprint('A blueprint needs at least one domain.');
        }

        $seen = [];
        $sum = 0.0;
        foreach ($domains as $domain) {
            if ($domain->weightPercent <= 0.0) {
                throw new InvalidExamBlueprint(sprintf('Domain "%s" must have a positive weight.', $domain->domainId));
            }
            if (isset($seen[$domain->domainId])) {
                throw new InvalidExamBlueprint(sprintf('Duplicate domain "%s".', $domain->domainId));
            }
            $seen[$domain->domainId] = true;
            $sum += $domain->weightPercent;
        }
        if (abs($sum - 100.0) > 0.01) {
            throw new InvalidExamBlueprint(sprintf('Domain weights must sum to 100, got %s.', $sum));
        }
    }
}
