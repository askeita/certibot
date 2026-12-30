<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Exception;

/** A sync produced zero chunks: almost certainly a wrong path/branch, never a legitimate "everything was deleted". */
final class EmptySnapshot extends IngestionException
{
}
