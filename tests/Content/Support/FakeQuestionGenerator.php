<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Application\Port\GeneratedQuestion;
use App\Content\Application\Port\GenerationRequest;
use App\Content\Application\Port\QuestionGeneratorPort;
use App\Content\Domain\BloomLevel;

/** Returns `$request->count` well-formed questions citing the first provided chunk, unless overridden. */
final class FakeQuestionGenerator implements QuestionGeneratorPort
{
    /** @var list<GenerationRequest> */
    public array $requests = [];

    /** @var list<GeneratedQuestion>|null */
    public ?array $forced = null;

    public function generate(GenerationRequest $request): array
    {
        $this->requests[] = $request;
        if (null !== $this->forced) {
            return $this->forced;
        }

        $questions = [];
        for ($i = 1; $i <= $request->count; ++$i) {
            $questions[] = new GeneratedQuestion(
                $request->concepts[0]->id,
                sprintf('Scenario %d about %s', $i, $request->objectiveTitle),
                ContentFixtures::options('B'),
                BloomLevel::Apply,
                [$request->chunks[0]->id],
                'fake-model',
            );
        }

        return $questions;
    }
}
