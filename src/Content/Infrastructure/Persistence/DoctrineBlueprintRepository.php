<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Persistence;

use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\CertificationTrack;
use App\Content\Domain\Repository\BlueprintRepository;
use Doctrine\ODM\MongoDB\DocumentManager;

final class DoctrineBlueprintRepository implements BlueprintRepository
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    public function saveTrack(CertificationTrack $track): void
    {
        $this->documentManager->persist($track);
        $this->documentManager->flush();
    }

    public function findTrack(string $trackId): ?CertificationTrack
    {
        return $this->documentManager->find(CertificationTrack::class, $trackId);
    }

    public function save(BlueprintVersion $blueprint): void
    {
        $this->documentManager->persist($blueprint);
        $this->documentManager->flush();
    }

    public function find(string $id): ?BlueprintVersion
    {
        return $this->documentManager->find(BlueprintVersion::class, $id);
    }

    public function findLatestForTrack(string $trackId): ?BlueprintVersion
    {
        $blueprint = $this->documentManager->createQueryBuilder(BlueprintVersion::class)
            ->field('trackId')->equals($trackId)
            ->sort('label', 'desc')
            ->limit(1)
            ->getQuery()
            ->getSingleResult();

        return $blueprint instanceof BlueprintVersion ? $blueprint : null;
    }
}
