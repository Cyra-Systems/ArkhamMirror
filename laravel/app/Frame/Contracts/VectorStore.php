<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

interface VectorStore
{
    public function createCollection(string $name, int $dimensions, string $metric = 'cosine', int $lists = 100, int $probes = 10): void;

    public function dropCollection(string $name): void;

    public function hasCollection(string $name): bool;

    /**
     * Upsert vectors into a collection.
     *
     * @param  list<array{id:string, embedding:list<float>, payload?:array<string,mixed>}>  $points
     */
    public function upsert(string $collection, array $points): int;

    public function delete(string $collection, string $id): bool;

    /**
     * Search a collection by query vector. Returns scored hits.
     *
     * @param  list<float>  $query
     * @param  array<string,mixed>  $filters
     * @return list<array{id:string,score:float,payload:array<string,mixed>}>
     */
    public function search(string $collection, array $query, int $k = 10, array $filters = []): array;

    public function count(string $collection): int;

    public function reindex(string $collection): void;
}
