<?php

declare(strict_types=1);

namespace App\Learning\Domain;

use App\Learning\Domain\Exception\InsufficientQuestionPool;
use Random\Randomizer;

final class ExamSampler
{
    public function __construct(private readonly Randomizer $randomizer)
    {
    }

    /**
     * @param array<string, list<ExamQuestionRef>> $poolByDomain
     *
     * @return list<ExamQuestionRef>
     */
    public function sample(ExamBlueprint $blueprint, array $poolByDomain): array
    {
        $pools = $this->usablePools($blueprint, $poolByDomain);

        $available = array_sum(array_map('count', $pools));
        if ($available < $blueprint->questionCount) {
            throw new InsufficientQuestionPool(sprintf(
                'Exam needs %d questions but only %d are available.',
                $blueprint->questionCount,
                $available,
            ));
        }

        $picked = [];
        foreach ($this->allocate($blueprint, $pools) as $domainId => $count) {
            if ($count > 0) {
                array_push($picked, ...\array_slice($this->randomizer->shuffleArray($pools[$domainId]), 0, $count));
            }
        }

        return $this->randomizer->shuffleArray($picked);
    }

    /**
     * Only blueprint domains count; a question appearing twice is kept once.
     *
     * @param array<string, list<ExamQuestionRef>> $poolByDomain
     *
     * @return array<string, list<ExamQuestionRef>>
     */
    private function usablePools(ExamBlueprint $blueprint, array $poolByDomain): array
    {
        $seen = [];
        $pools = [];
        foreach ($blueprint->domains as $domain) {
            $pools[$domain->domainId] = [];
            foreach ($poolByDomain[$domain->domainId] ?? [] as $question) {
                if (!isset($seen[$question->questionId])) {
                    $seen[$question->questionId] = true;
                    $pools[$domain->domainId][] = $question;
                }
            }
        }

        return $pools;
    }

    /**
     * @param array<string, list<ExamQuestionRef>> $pools
     *
     * @return array<string, int>
     */
    private function allocate(ExamBlueprint $blueprint, array $pools): array
    {
        $quotas = $this->largestRemainderQuotas($blueprint);

        $allocation = [];
        $shortfall = 0;
        foreach ($quotas as $domainId => $quota) {
            $allocation[$domainId] = min($quota, \count($pools[$domainId]));
            $shortfall += $quota - $allocation[$domainId];
        }

        $byWeight = $blueprint->domains;
        usort($byWeight, static fn (ExamDomainWeight $a, ExamDomainWeight $b): int => $b->weightPercent <=> $a->weightPercent);
        foreach ($byWeight as $domain) {
            $take = min($shortfall, \count($pools[$domain->domainId]) - $allocation[$domain->domainId]);
            $allocation[$domain->domainId] += $take;
            $shortfall -= $take;
        }

        return $allocation;
    }

    /** @return array<string, int> */
    private function largestRemainderQuotas(ExamBlueprint $blueprint): array
    {
        $quotas = [];
        $remainders = [];
        foreach ($blueprint->domains as $index => $domain) {
            $exact = $blueprint->questionCount * $domain->weightPercent / 100;
            $quotas[$domain->domainId] = (int) floor($exact);
            $remainders[] = ['domain' => $domain, 'index' => $index, 'remainder' => $exact - floor($exact)];
        }

        usort($remainders, static fn (array $a, array $b): int => [$b['remainder'], $b['domain']->weightPercent, $a['index']]
            <=> [$a['remainder'], $a['domain']->weightPercent, $b['index']]);

        $leftover = $blueprint->questionCount - array_sum($quotas);
        for ($i = 0; $i < $leftover; ++$i) {
            ++$quotas[$remainders[$i]['domain']->domainId];
        }

        return $quotas;
    }
}
