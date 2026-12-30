<?php

declare(strict_types=1);

namespace App\Learning\Domain;

enum LearnItemKind: string
{
    case Review = 'review';
    case New = 'new';
}
