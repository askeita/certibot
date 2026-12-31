<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

final readonly class OptionView
{
    public function __construct(public string $key, public string $text, public bool $correct, public string $explanation)
    {
    }
}
