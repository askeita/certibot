<?php

declare(strict_types=1);

namespace App\Learning\Infrastructure\Acl;

use App\Content\Application\Api\BlueprintReader;
use App\Content\Application\Api\DomainView;
use App\Learning\Application\Port\ExamBlueprintProvider;
use App\Learning\Domain\ExamBlueprint;
use App\Learning\Domain\ExamDomainWeight;
use App\Learning\Domain\Exception\InvalidExamBlueprint;

/** Anti-corruption adapter: translates Content's blueprint view into Learning's exam rules. */
final class ContentExamBlueprintProvider implements ExamBlueprintProvider
{
    public function __construct(private readonly BlueprintReader $blueprints)
    {
    }

    public function forTrack(string $trackId): ExamBlueprint
    {
        $view = $this->blueprints->latestForTrack($trackId)
            ?? throw new InvalidExamBlueprint(sprintf('No exam blueprint exists for track "%s".', $trackId));

        return new ExamBlueprint(
            $view->trackId,
            $view->blueprintVersionId,
            $view->durationMinutes,
            $view->passThresholdPercent,
            $view->questionCount,
            array_map(static fn (DomainView $d): ExamDomainWeight => new ExamDomainWeight($d->id, $d->name, $d->weightPercent), $view->domains),
        );
    }
}
