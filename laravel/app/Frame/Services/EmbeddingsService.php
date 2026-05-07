<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Contracts\EmbeddingProvider;
use Illuminate\Support\Facades\Cache;
use OpenAI\Contracts\ClientContract as OpenAIClient;

/**
 * OpenAI-backed embeddings with caching.
 *
 * Replaces the local sentence-transformers stack from the Python
 * implementation. The user explicitly chose external APIs.
 */
final class EmbeddingsService implements EmbeddingProvider
{
    public function __construct(
        private readonly OpenAIClient $client,
        private readonly string $model,
        private readonly int $dimensions,
        private readonly int $batchSize = 64,
        private readonly int $cacheTtl = 60 * 60 * 24 * 30,
    ) {}

    public function embed(string|array $input, ?string $model = null): array
    {
        $texts = is_string($input) ? [$input] : array_values($input);
        $model = $model ?? $this->model;

        $results = array_fill(0, count($texts), null);
        $missingIndexes = [];
        $missingTexts = [];

        foreach ($texts as $i => $t) {
            $key = $this->cacheKey($model, $t);
            $cached = Cache::get($key);
            if (is_array($cached)) {
                $results[$i] = array_map('floatval', $cached);
            } else {
                $missingIndexes[] = $i;
                $missingTexts[] = $t;
            }
        }

        foreach (array_chunk($missingTexts, $this->batchSize, true) as $chunk) {
            $payload = ['model' => $model, 'input' => array_values($chunk)];
            $response = $this->client->embeddings()->create($payload);
            $idx = 0;
            foreach ($chunk as $origIdx => $t) {
                $vector = $response->embeddings[$idx]->embedding ?? [];
                $vector = array_map('floatval', $vector);
                $resultIdx = $missingIndexes[array_search($origIdx, array_keys($chunk), true) === false ? $idx : array_search($origIdx, array_keys($chunk), true)];
                // ensure correct mapping back into $results
                $globalIdx = $missingIndexes[array_search($origIdx, $missingIndexes, true)] ?? null;
                if ($globalIdx === null) {
                    $globalIdx = $missingIndexes[$idx];
                }
                $results[$globalIdx] = $vector;
                Cache::put($this->cacheKey($model, $t), $vector, $this->cacheTtl);
                $idx++;
            }
        }

        // Any still-null (shouldn't happen) -> empty vectors
        foreach ($results as $i => $v) {
            if ($v === null) {
                $results[$i] = array_fill(0, $this->dimensions, 0.0);
            }
        }

        return $results;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function model(): string
    {
        return $this->model;
    }

    private function cacheKey(string $model, string $text): string
    {
        return 'embed:'.$model.':'.hash('sha256', $text);
    }
}
