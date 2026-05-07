<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

use App\Frame\Services\LlmResponse;

interface LlmProvider
{
    /**
     * @param  list<array{role:string,content:string}>  $messages
     * @param  array<string,mixed>  $options
     */
    public function chat(array $messages, array $options = []): LlmResponse;

    /**
     * Structured JSON extraction. Returns the parsed JSON, retrying on parse failure.
     *
     * @param  list<array{role:string,content:string}>  $messages
     * @param  array<string,mixed>  $schema  JSON schema describing the desired shape
     * @param  array<string,mixed>  $options
     * @return array<string,mixed>
     */
    public function extractJson(array $messages, array $schema, array $options = []): array;

    public function model(): string;
}
