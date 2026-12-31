<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

final readonly class BlueprintView
{
    /**
     * @param list<DomainView>  $domains
     * @param list<ConceptView> $concepts all concepts of the blueprint (prerequisite graph for Learn Mode)
     */
    public function __construct(
        public string $trackId,
        public string $blueprintVersionId,
        public string $label,
        public int $durationMinutes,
        public float $passThresholdPercent,
        public int $questionCount,
        public array $domains,
        public array $concepts,
    ) {
    }
}
