<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

interface EmbeddingProvider
{
    /**
     * Generate embeddings for one or more texts.
     *
     * @param  string|list<string>  $input
     * @return list<list<float>>
     */
    public function embed(string|array $input, ?string $model = null): array;

    public function dimensions(): int;

    public function model(): string;
}
