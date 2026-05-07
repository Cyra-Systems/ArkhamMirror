<?php

declare(strict_types=1);

namespace App\Frame\Services;

final class LlmResponse
{
    public function __construct(
        public readonly string $content,
        public readonly string $model,
        public readonly ?string $finishReason = null,
        public readonly ?int $promptTokens = null,
        public readonly ?int $completionTokens = null,
        public readonly ?int $totalTokens = null,
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'model' => $this->model,
            'finish_reason' => $this->finishReason,
            'prompt_tokens' => $this->promptTokens,
            'completion_tokens' => $this->completionTokens,
            'total_tokens' => $this->totalTokens,
        ];
    }
}
