<?php

declare(strict_types=1);

namespace App\Content\Application\Message;

/** Stage 3 (critique): second-pass verification of one question version. */
final readonly class CritiqueQuestionDraft
{
    public function __construct(public string $questionId, public int $versionNumber)
    {
    }
}
