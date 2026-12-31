<?php

declare(strict_types=1);

namespace App\Content\Domain\Repository;

use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\CertificationTrack;

interface BlueprintRepository
{
    public function saveTrack(CertificationTrack $track): void;

    public function findTrack(string $trackId): ?CertificationTrack;

    public function save(BlueprintVersion $blueprint): void;

    public function find(string $id): ?BlueprintVersion;

    /** Latest = highest label (labels are sortable, e.g. "2026-01"). */
    public function findLatestForTrack(string $trackId): ?BlueprintVersion;
}
