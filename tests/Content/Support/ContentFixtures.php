<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Application\Port\SourceChunk;
use App\Content\Domain\AnswerOption;
use App\Content\Domain\BlueprintVersion;
use App\Content\Domain\BloomLevel;
use App\Content\Domain\Citation;
use App\Content\Domain\ConceptNode;
use App\Content\Domain\ExamDomain;
use App\Content\Domain\ExamObjective;
use App\Content\Domain\QuestionVersion;

final class ContentFixtures
{
    /** @return list<AnswerOption> */
    public static function options(string $correct = 'A'): array
    {
        return array_map(
            static fn (string $key): AnswerOption => new AnswerOption($key, "Option $key", $key === $correct, "Why $key"),
            QuestionVersion::OPTION_KEYS,
        );
    }

    public static function version(int $number = 1, string $chunkId = 'chunk-1', string $hash = 'hash-1'): QuestionVersion
    {
        return new QuestionVersion(
            $number,
            'Which setting applies?',
            self::options('C'),
            BloomLevel::Apply,
            [new Citation($chunkId, $hash)],
            new \DateTimeImmutable('2026-01-15 12:00:00'),
            'fake-model',
        );
    }

    public static function chunk(string $id = 'chunk-1', string $hash = 'hash-1'): SourceChunk
    {
        return new SourceChunk($id, "Title $id", "Content of $id", $hash, "https://docs.example/$id", 'CC BY 4.0');
    }

    public static function blueprint(): BlueprintVersion
    {
        return new BlueprintVersion('gh-200', '2026-01', 100, 70.0, 20, [
            new ExamDomain('d1', 'Domain one', 60.0, [
                new ExamObjective('o1', 'Objective one', [new ConceptNode('c1', 'Concept one'), new ConceptNode('c2', 'Concept two', ['c1'])], ['actions']),
            ]),
            new ExamDomain('d2', 'Domain two', 40.0, [
                new ExamObjective('o2', 'Objective two', [new ConceptNode('c3', 'Concept three', ['c2'])]),
            ]),
        ]);
    }

    /** @return array<string, mixed> */
    public static function blueprintData(): array
    {
        return [
            'track' => ['code' => 'GH-200', 'name' => 'GitHub Actions', 'sources' => ['github-docs']],
            'version' => '2026-01',
            'durationMinutes' => 100,
            'passThresholdPercent' => 70,
            'questionCount' => 20,
            'domains' => [
                ['id' => 'd1', 'name' => 'Domain one', 'weightPercent' => 60, 'objectives' => [
                    ['id' => 'o1', 'title' => 'Objective one', 'searchTerms' => ['actions'], 'concepts' => [
                        ['id' => 'c1', 'name' => 'Concept one'],
                        ['id' => 'c2', 'name' => 'Concept two', 'prerequisites' => ['c1']],
                    ]],
                ]],
                ['id' => 'd2', 'name' => 'Domain two', 'weightPercent' => 40, 'objectives' => [
                    ['id' => 'o2', 'title' => 'Objective two', 'concepts' => ['c3']],
                ]],
            ],
        ];
    }
}
