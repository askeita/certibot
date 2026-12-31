<?php

declare(strict_types=1);

namespace App\Tests\Learning\Domain;

use App\Learning\Domain\Exception\InsufficientQuestionPool;
use App\Learning\Domain\ExamBlueprint;
use App\Learning\Domain\ExamDomainWeight;
use App\Learning\Domain\ExamQuestionRef;
use App\Learning\Domain\ExamSampler;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class ExamSamplerTest extends TestCase
{
    private function sampler(int $seed = 42): ExamSampler
    {
        return new ExamSampler(new Randomizer(new Mt19937($seed)));
    }

    /** @param array<string, float> $weights */
    private function blueprint(int $count, array $weights): ExamBlueprint
    {
        $domains = [];
        foreach ($weights as $id => $weight) {
            $domains[] = new ExamDomainWeight($id, strtoupper($id), $weight);
        }

        return new ExamBlueprint('track', 'bp1', 90, 70.0, $count, $domains);
    }

    /** @return list<ExamQuestionRef> */
    private function pool(string $domain, int $size): array
    {
        return array_map(
            static fn (int $i): ExamQuestionRef => new ExamQuestionRef("$domain-$i", 1, $domain, 'A'),
            range(1, $size),
        );
    }

    /**
     * @param list<ExamQuestionRef> $sample
     *
     * @return array<string, int>
     */
    private function countByDomain(array $sample): array
    {
        $counts = [];
        foreach ($sample as $question) {
            $counts[$question->domainId] = ($counts[$question->domainId] ?? 0) + 1;
        }
        ksort($counts);

        return $counts;
    }

    public function testQuotasFollowWeights(): void
    {
        $sample = $this->sampler()->sample(
            $this->blueprint(40, ['a' => 50.0, 'b' => 30.0, 'c' => 20.0]),
            ['a' => $this->pool('a', 50), 'b' => $this->pool('b', 50), 'c' => $this->pool('c', 50)],
        );

        self::assertSame(['a' => 20, 'b' => 12, 'c' => 8], $this->countByDomain($sample));
    }

    public function testLargestRemainderAllocatesExactlyQuestionCount(): void
    {
        $sample = $this->sampler()->sample(
            $this->blueprint(10, ['a' => 33.33, 'b' => 33.33, 'c' => 33.34]),
            ['a' => $this->pool('a', 20), 'b' => $this->pool('b', 20), 'c' => $this->pool('c', 20)],
        );

        self::assertSame(['a' => 3, 'b' => 3, 'c' => 4], $this->countByDomain($sample));
    }

    public function testShortfallIsRedistributedToHighestWeightDomainFirst(): void
    {
        $sample = $this->sampler()->sample(
            $this->blueprint(20, ['a' => 50.0, 'b' => 30.0, 'c' => 20.0]),
            ['a' => $this->pool('a', 4), 'b' => $this->pool('b', 50), 'c' => $this->pool('c', 50)],
        );

        self::assertSame(['a' => 4, 'b' => 12, 'c' => 4], $this->countByDomain($sample));
    }

    public function testThrowsWhenPoolIsSmallerThanQuestionCount(): void
    {
        $this->expectException(InsufficientQuestionPool::class);

        $this->sampler()->sample(
            $this->blueprint(10, ['a' => 50.0, 'b' => 50.0]),
            ['a' => $this->pool('a', 4), 'b' => $this->pool('b', 5)],
        );
    }

    public function testNoDuplicatesEvenIfAQuestionIsListedInSeveralDomains(): void
    {
        $shared = new ExamQuestionRef('shared', 1, 'a', 'A');
        $sample = $this->sampler()->sample(
            $this->blueprint(3, ['a' => 50.0, 'b' => 50.0]),
            ['a' => [$shared, ...$this->pool('a', 1)], 'b' => [$shared, ...$this->pool('b', 1)]],
        );

        $ids = array_map(static fn (ExamQuestionRef $q): string => $q->questionId, $sample);
        self::assertCount(3, $sample);
        self::assertSame($ids, array_values(array_unique($ids)));
    }

    public function testSameSeedGivesSameSampleAndDifferentSeedDiffers(): void
    {
        $blueprint = $this->blueprint(10, ['a' => 50.0, 'b' => 50.0]);
        $pool = ['a' => $this->pool('a', 30), 'b' => $this->pool('b', 30)];

        $first = $this->sampler(7)->sample($blueprint, $pool);

        self::assertEquals($first, $this->sampler(7)->sample($blueprint, $pool));
        self::assertNotEquals($first, $this->sampler(8)->sample($blueprint, $pool));
    }
}
