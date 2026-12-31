<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidQuestion;

/**
 * Immutable snapshot of a question's content. Editing a question creates a new version, so
 * exam attempts taken against an earlier version keep their meaning and score.
 */
final readonly class QuestionVersion
{
    public const OPTION_KEYS = ['A', 'B', 'C', 'D'];

    /**
     * @param list<AnswerOption> $options
     * @param list<Citation>     $citations
     */
    public function __construct(
        public int $number,
        public string $stem,
        public array $options,
        public BloomLevel $bloomLevel,
        public array $citations,
        public \DateTimeImmutable $createdAt,
        public string $generatedBy,
    ) {
        if ($number < 1) {
            throw new InvalidQuestion('A version number starts at 1.');
        }
        if ('' === trim($stem)) {
            throw new InvalidQuestion('A question needs a stem.');
        }
        if ([] === $citations) {
            throw new InvalidQuestion('A question must cite at least one documentation chunk.');
        }

        $keys = array_map(static fn (AnswerOption $option): string => $option->key, $options);
        if (self::OPTION_KEYS !== $keys) {
            throw new InvalidQuestion(sprintf('A question needs exactly the options %s, in order.', implode(', ', self::OPTION_KEYS)));
        }
        if (1 !== count(array_filter($options, static fn (AnswerOption $option): bool => $option->correct))) {
            throw new InvalidQuestion('A question needs exactly one correct option.');
        }
    }

    public function correctOptionKey(): string
    {
        foreach ($this->options as $option) {
            if ($option->correct) {
                return $option->key;
            }
        }

        throw new \LogicException('Unreachable: the constructor guarantees one correct option.');
    }

    /** @return list<string> */
    public function citedChunkIds(): array
    {
        return array_values(array_unique(array_map(static fn (Citation $citation): string => $citation->chunkId, $this->citations)));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'stem' => $this->stem,
            'options' => array_map(static fn (AnswerOption $option): array => $option->toArray(), $this->options),
            'bloomLevel' => $this->bloomLevel->value,
            'citations' => array_map(static fn (Citation $citation): array => $citation->toArray(), $this->citations),
            'createdAt' => $this->createdAt->format(\DATE_ATOM),
            'generatedBy' => $this->generatedBy,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['number'],
            (string) $data['stem'],
            array_map(AnswerOption::fromArray(...), array_values($data['options'])),
            BloomLevel::from((string) $data['bloomLevel']),
            array_map(Citation::fromArray(...), array_values($data['citations'])),
            new \DateTimeImmutable((string) $data['createdAt']),
            (string) $data['generatedBy'],
        );
    }
}
