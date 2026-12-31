<?php

declare(strict_types=1);

namespace App\Content\Domain;

/** Bloom's taxonomy level of the cognitive skill a question exercises. */
enum BloomLevel: string
{
    case Remember = 'REMEMBER';
    case Understand = 'UNDERSTAND';
    case Apply = 'APPLY';
    case Analyze = 'ANALYZE';
    case Evaluate = 'EVALUATE';
    case Create = 'CREATE';
}
