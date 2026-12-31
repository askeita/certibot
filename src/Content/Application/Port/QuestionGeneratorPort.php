<?php

declare(strict_types=1);

namespace App\Content\Application\Port;

/** Port: LLM that writes original scenario questions from documentation chunks (structured output). */
interface QuestionGeneratorPort
{
    /**
     * @return list<GeneratedQuestion> may return fewer than requested; invalid items must not be returned
     *
     * @throws \RuntimeException when the provider fails (lets the messenger retry strategy apply)
     */
    public function generate(GenerationRequest $request): array;
}
