<?php

declare(strict_types=1);

namespace App\Tests\Content\Support;

use App\Content\Application\Port\CritiqueVerdict;
use App\Content\Application\Port\QuestionCriticPort;
use App\Content\Domain\QuestionVersion;

final class FakeQuestionCritic implements QuestionCriticPort
{
    /** @var list<string> */
    public array $issues = [];

    public function critique(QuestionVersion $version, array $citedChunks): CritiqueVerdict
    {
        return new CritiqueVerdict([] === $this->issues, $this->issues, 'fake-critic');
    }
}
