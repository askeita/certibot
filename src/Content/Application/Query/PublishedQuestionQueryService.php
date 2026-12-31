<?php

declare(strict_types=1);

namespace App\Content\Application\Query;

use App\Content\Application\Api\OptionView;
use App\Content\Application\Api\PublishedQuestionReader;
use App\Content\Application\Api\PublishedQuestionView;
use App\Content\Domain\AnswerOption;
use App\Content\Domain\Question;
use App\Content\Domain\Repository\QuestionRepository;

final class PublishedQuestionQueryService implements PublishedQuestionReader
{
    public function __construct(private readonly QuestionRepository $questions)
    {
    }

    public function publishedByBlueprint(string $blueprintVersionId): array
    {
        return array_map($this->toView(...), $this->questions->findPublishedByBlueprint($blueprintVersionId));
    }

    public function findPublished(string $questionId): ?PublishedQuestionView
    {
        $question = $this->questions->find($questionId);

        return null !== $question && $question->isPublished() ? $this->toView($question) : null;
    }

    private function toView(Question $question): PublishedQuestionView
    {
        $version = $question->currentVersion();

        return new PublishedQuestionView(
            $question->id(),
            $version->number,
            $question->domainId(),
            $question->conceptId(),
            $version->stem,
            $version->bloomLevel->value,
            array_map(static fn (AnswerOption $o): OptionView => new OptionView($o->key, $o->text, $o->correct, $o->explanation), $version->options),
            $version->correctOptionKey(),
        );
    }
}
