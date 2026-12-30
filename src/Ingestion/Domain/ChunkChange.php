<?php

declare(strict_types=1);

namespace App\Ingestion\Domain;

enum ChunkChange
{
    case Added;
    case Changed;
    case Unchanged;
}
