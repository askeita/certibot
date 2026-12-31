<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

/** Public API of the Content context: official exam structure. */
interface BlueprintReader
{
    /** Latest blueprint version of a track, or null when the track is unknown. */
    public function latestForTrack(string $trackId): ?BlueprintView;
}
