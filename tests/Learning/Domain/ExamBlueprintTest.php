<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\Exception\InvalidExamBlueprint;
use App\Learning\Domain\ExamBlueprint;
use App\Learning\Domain\ExamDomainWeight;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExamBlueprintTest extends TestCase
{
    public function testAcceptsWeightsSummingToOneHundredWithinTolerance(): void
    {
        $blueprint = new ExamBlueprint('t', 'bp1', 90, 70.0, 10, [
            new ExamDomainWeight('a', 'A', 33.33),
            new ExamDomainWeight('b', 'B', 33.33),
            new ExamDomainWeight('c', 'C', 33.34),
        ]);

        self::assertCount(3, $blueprint->domains);
    }

    /** @param list<ExamDomainWeight> $domains */
    #[DataProvider('invalidBlueprints')]
    public function testRejectsInvalidBlueprint(int $duration, float $threshold, int $count, array $domains): void
    {
        $this->expectException(InvalidExamBlueprint::class);

        new ExamBlueprint('t', 'bp1', $duration, $threshold, $count, $domains);
    }

    /** @return iterable<string, array{int, float, int, list<ExamDomainWeight>}> */
    public static function invalidBlueprints(): iterable
    {
        $ok = [new ExamDomainWeight('a', 'A', 100.0)];

        yield 'weights not summing to 100' => [90, 70.0, 10, [new ExamDomainWeight('a', 'A', 60.0), new ExamDomainWeight('b', 'B', 30.0)]];
        yield 'negative weight' => [90, 70.0, 10, [new ExamDomainWeight('a', 'A', 120.0), new ExamDomainWeight('b', 'B', -20.0)]];
        yield 'duplicate domain' => [90, 70.0, 10, [new ExamDomainWeight('a', 'A', 50.0), new ExamDomainWeight('a', 'A', 50.0)]];
        yield 'no domain' => [90, 70.0, 10, []];
        yield 'zero duration' => [0, 70.0, 10, $ok];
        yield 'zero questions' => [90, 70.0, 0, $ok];
        yield 'threshold above 100' => [90, 101.0, 10, $ok];
    }
}
