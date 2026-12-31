<?php

declare(strict_types=1);

namespace App\Learning\Application\Port;

use App\Learning\Domain\ExamBlueprint;

/** Port: the exam rules of a track, as defined by the content catalogue. */
interface ExamBlueprintProvider
{
    public function forTrack(string $trackId): ExamBlueprint;
}
