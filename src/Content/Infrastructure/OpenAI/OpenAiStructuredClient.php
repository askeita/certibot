<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\OpenAI;

use OpenAI;

/**
 * Thin wrapper over OpenAI chat completions with Structured Outputs (strict JSON Schema).
 * The only class of the Content context that knows the vendor SDK.
 */
class OpenAiStructuredClient
{
    public function __construct(private readonly string $apiKey)
    {
    }

    /**
     * @param array<string, mixed> $schema JSON Schema (strict mode: all properties required, no additional ones)
     *
     * @return array<string, mixed> decoded JSON answer
     *
     * @throws \RuntimeException on missing key, transport error, refusal or invalid JSON
     */
    public function complete(string $model, string $system, string $user, string $schemaName, array $schema, int $maxTokens, float $temperature): array
    {
        if ('' === $this->apiKey || 'YOUR_OPENAI_API_KEY' === $this->apiKey) {
            throw new \RuntimeException('OPENAI_API_KEY is not configured.');
        }

        try {
            $response = OpenAI::client($this->apiKey)->chat()->create([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => ['name' => $schemaName, 'strict' => true, 'schema' => $schema],
                ],
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
            ]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('OpenAI request failed: '.$e->getMessage(), 0, $e);
        }

        $content = $response->choices[0]->message->content ?? null;
        if (null === $content) {
            throw new \RuntimeException('OpenAI returned no content (possible refusal).');
        }

        try {
            $decoded = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('OpenAI returned invalid JSON: '.$e->getMessage(), 0, $e);
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException('OpenAI returned a non-object JSON answer.');
        }

        return $decoded;
    }
}
