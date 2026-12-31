<?php

declare(strict_types=1);

namespace App\Content\Application\Api;

/** Public API of the Content context: the only questions users may ever see are PUBLISHED ones. */
interface PublishedQuestionReader
{
    /** @return list<PublishedQuestionView> */
    public function publishedByBlueprint(string $blueprintVersionId): array;

    public function findPublished(string $questionId): ?PublishedQuestionView;
}
