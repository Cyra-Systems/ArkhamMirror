<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

interface OcrProvider
{
    /**
     * Extract text from an image / PDF.
     *
     * @return array{text:string, blocks:list<array<string,mixed>>, language:?string, confidence:?float}
     */
    public function extract(string $path, array $options = []): array;
}
