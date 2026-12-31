<?php

declare(strict_types=1);

namespace App\Billing\Domain;

enum EntitlementScope: string
{
    case TrackPass = 'TRACK_PASS';
    case AllAccess = 'ALL_ACCESS';
}
