<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidQuestion;

/** One answer choice with the explanation of why it is right or wrong. */
final readonly class AnswerOption
{
    public function __construct(
        public string $key,
        public string $text,
        public bool $correct,
        public string $explanation,
    ) {
        if ('' === trim($key) || '' === trim($text)) {
            throw new InvalidQuestion('An answer option needs a key and a text.');
        }
        if ('' === trim($explanation)) {
            throw new InvalidQuestion(sprintf('Option "%s" needs an explanation.', $key));
        }
    }

    /** @return array{key: string, text: string, correct: bool, explanation: string} */
    public function toArray(): array
    {
        return ['key' => $this->key, 'text' => $this->text, 'correct' => $this->correct, 'explanation' => $this->explanation];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['key'], (string) $data['text'], (bool) $data['correct'], (string) $data['explanation']);
    }
}
