<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

/** A PUBLISHED question pinned to the version that was published. */
final readonly class PublishedQuestionView
{
    /** @param list<OptionView> $options */
    public function __construct(
        public string $questionId,
        public int $versionNumber,
        public string $domainId,
        public string $conceptId,
        public string $stem,
        public string $bloomLevel,
        public array $options,
        public string $correctOptionKey,
    ) {
    }
}
