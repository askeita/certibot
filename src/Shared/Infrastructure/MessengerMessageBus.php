<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;

/** Adapter: routes messages through Symfony Messenger (sync:// in dev, async transport in prod). */
final readonly class MessengerMessageBus implements MessageBus
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    public function dispatch(object $message): void
    {
        $this->bus->dispatch($message);
    }
}
