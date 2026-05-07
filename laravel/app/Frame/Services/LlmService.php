<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Contracts\LlmProvider;
use OpenAI\Contracts\ClientContract as OpenAIClient;

/**
 * OpenAI-compatible LLM client. Works against OpenAI, OpenRouter, LM Studio,
 * Ollama, etc. via the OPENAI_BASE_URI env var.
 */
final class LlmService implements LlmProvider
{
    public function __construct(
        private readonly OpenAIClient $client,
        private readonly string $model,
        private readonly int $maxTokens = 4096,
    ) {}

    public function chat(array $messages, array $options = []): LlmResponse
    {
        $payload = [
            'model' => (string) ($options['model'] ?? $this->model),
            'messages' => $messages,
            'temperature' => (float) ($options['temperature'] ?? 0.2),
            'max_tokens' => (int) ($options['max_tokens'] ?? $this->maxTokens),
        ];
        if (isset($options['top_p'])) {
            $payload['top_p'] = (float) $options['top_p'];
        }
        if (isset($options['response_format'])) {
            $payload['response_format'] = $options['response_format'];
        }

        $r = $this->client->chat()->create($payload);

        $choice = $r->choices[0] ?? null;
        $content = (string) ($choice?->message?->content ?? '');

        return new LlmResponse(
            content: $content,
            model: (string) ($r->model ?? $payload['model']),
            finishReason: $choice?->finishReason,
            promptTokens: $r->usage?->promptTokens ?? null,
            completionTokens: $r->usage?->completionTokens ?? null,
            totalTokens: $r->usage?->totalTokens ?? null,
        );
    }

    public function extractJson(array $messages, array $schema, array $options = []): array
    {
        $opts = $options + [
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.0,
        ];
        $maxAttempts = (int) ($options['max_attempts'] ?? 3);

        $err = null;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $resp = $this->chat($messages, $opts);
            $decoded = json_decode($resp->content, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            $err = json_last_error_msg();
            $messages[] = [
                'role' => 'user',
                'content' => 'The previous response was not valid JSON ('.$err.'). Reply with only valid JSON matching the schema.',
            ];
        }

        throw new \RuntimeException('LLM failed to return valid JSON after '.$maxAttempts.' attempts: '.$err);
    }

    public function model(): string
    {
        return $this->model;
    }
}
