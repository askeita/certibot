<?php

declare(strict_types=1);

namespace App\Content\Domain;

/** Reference to the exact documentation chunk (and its content at generation time) a question relies on. */
final readonly class Citation
{
    public function __construct(public string $chunkId, public string $contentHash)
    {
        if ('' === $chunkId || '' === $contentHash) {
            throw new Exception\InvalidQuestion('A citation needs a chunk id and a content hash.');
        }
    }

    /** @return array{chunkId: string, contentHash: string} */
    public function toArray(): array
    {
        return ['chunkId' => $this->chunkId, 'contentHash' => $this->contentHash];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['chunkId'], (string) $data['contentHash']);
    }
}
