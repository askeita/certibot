<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Application\MessageBus;

final class RecordingMessageBus implements MessageBus
{
    /** @var list<object> */
    public array $messages = [];

    public function dispatch(object $message): void
    {
        $this->messages[] = $message;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    public function ofType(string $class): array
    {
        return array_values(array_filter($this->messages, static fn (object $m): bool => $m instanceof $class));
    }
}
