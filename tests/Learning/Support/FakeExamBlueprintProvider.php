<?php

declare(strict_types=1);

namespace App\Tests\Learning\Support;

use App\Learning\Application\Port\ExamBlueprintProvider;
use App\Learning\Domain\ExamBlueprint;

final class FakeExamBlueprintProvider implements ExamBlueprintProvider
{
    public function __construct(public ExamBlueprint $blueprint)
    {
    }

    public function forTrack(string $trackId): ExamBlueprint
    {
        return $this->blueprint;
    }
}
