<?php

declare(strict_types=1);

namespace App\Content\Domain;

/** Outcome of the second-pass LLM verification of one question version. */
final readonly class Critique
{
    /** @param list<string> $issues ambiguous wording, outdated syntax, claims unsupported by the cited chunks… */
    public function __construct(
        public int $versionNumber,
        public bool $passed,
        public array $issues,
        public string $model,
        public \DateTimeImmutable $at,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'versionNumber' => $this->versionNumber,
            'passed' => $this->passed,
            'issues' => $this->issues,
            'model' => $this->model,
            'at' => $this->at->format(\DATE_ATOM),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['versionNumber'],
            (bool) $data['passed'],
            array_map('strval', array_values($data['issues'])),
            (string) $data['model'],
            new \DateTimeImmutable((string) $data['at']),
        );
    }
}
