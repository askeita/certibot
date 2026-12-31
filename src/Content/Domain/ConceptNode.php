<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidBlueprint;

/** Learnable unit of an objective; `prerequisiteIds` drives the Learn Mode unlock order. */
final readonly class ConceptNode
{
    /** @param list<string> $prerequisiteIds */
    public function __construct(public string $id, public string $name, public array $prerequisiteIds = [])
    {
        if ('' === trim($id) || '' === trim($name)) {
            throw new InvalidBlueprint('A concept needs an id and a name.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'prerequisiteIds' => $this->prerequisiteIds];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['id'], (string) $data['name'], array_map('strval', array_values($data['prerequisiteIds'] ?? [])));
    }
}
