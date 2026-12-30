<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\CertificationTrack;
use App\Content\Domain\Repository\BlueprintRepository;

final class InMemoryBlueprintRepository implements BlueprintRepository
{
    /** @var array<string, CertificationTrack> */
    public array $tracks = [];

    /** @var array<string, BlueprintVersion> */
    public array $blueprints = [];

    public function saveTrack(CertificationTrack $track): void
    {
        $this->tracks[$track->id()] = $track;
    }

    public function findTrack(string $trackId): ?CertificationTrack
    {
        return $this->tracks[$trackId] ?? null;
    }

    public function save(BlueprintVersion $blueprint): void
    {
        $this->blueprints[$blueprint->id()] = $blueprint;
    }

    public function find(string $id): ?BlueprintVersion
    {
        return $this->blueprints[$id] ?? null;
    }

    public function findLatestForTrack(string $trackId): ?BlueprintVersion
    {
        $mine = array_filter($this->blueprints, static fn (BlueprintVersion $b): bool => $b->trackId() === $trackId);
        usort($mine, static fn (BlueprintVersion $a, BlueprintVersion $b): int => strcmp($b->label(), $a->label()));

        return $mine[0] ?? null;
    }
}
