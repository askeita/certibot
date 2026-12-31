<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidBlueprint;

/** Exam domain with its official percentage weight. */
final readonly class ExamDomain
{
    /** @param list<ExamObjective> $objectives */
    public function __construct(
        public string $id,
        public string $name,
        public float $weightPercent,
        public array $objectives,
    ) {
        if ('' === trim($id) || '' === trim($name)) {
            throw new InvalidBlueprint('A domain needs an id and a name.');
        }
        if ($weightPercent <= 0.0 || $weightPercent > 100.0) {
            throw new InvalidBlueprint(sprintf('Domain "%s" weight must be in ]0, 100].', $id));
        }
        if ([] === $objectives) {
            throw new InvalidBlueprint(sprintf('Domain "%s" needs at least one objective.', $id));
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'weightPercent' => $this->weightPercent,
            'objectives' => array_map(static fn (ExamObjective $objective): array => $objective->toArray(), $this->objectives),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['name'],
            (float) $data['weightPercent'],
            array_map(ExamObjective::fromArray(...), array_values($data['objectives'] ?? [])),
        );
    }
}
