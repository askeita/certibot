<?php

declare(strict_types=1);

namespace App\Shared\Application;

/** Port: fire-and-forget dispatch of commands/events (sync or async is an infrastructure decision). */
interface MessageBus
{
    public function dispatch(object $message): void;
}
