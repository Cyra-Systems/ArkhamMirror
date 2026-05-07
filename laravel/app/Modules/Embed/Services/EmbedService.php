<?php

declare(strict_types=1);

namespace App\Modules\Embed\Services;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\VectorStore;

/**
 * Coordinates batched embedding generation and storage in pgvector.
 * Mirrors packages/arkham-shard-embed.
 */
final class EmbedService
{
    public function __construct(
        private readonly EmbeddingProvider $embeddings,
        private readonly VectorStore $vectors,
        private readonly EventBus $events,
    ) {}

    /**
     * Embed and store one or more text items in a collection.
     *
     * @param  list<array{id:string, text:string, payload?:array<string,mixed>}>  $items
     */
    public function embedAndStore(string $collection, array $items): int
    {
        if (! $items) {
            return 0;
        }

        if (! $this->vectors->hasCollection($collection)) {
            $this->vectors->createCollection(
                $collection,
                $this->embeddings->dimensions(),
                'cosine',
            );
        }

        $texts = array_map(static fn (array $i): string => (string) $i['text'], $items);
        $vectors = $this->embeddings->embed($texts);

        $points = [];
        foreach ($items as $idx => $item) {
            $points[] = [
                'id' => (string) $item['id'],
                'embedding' => $vectors[$idx] ?? [],
                'payload' => array_merge($item['payload'] ?? [], ['text' => $texts[$idx]]),
            ];
        }
        $count = $this->vectors->upsert($collection, $points);
        $this->events->emit('embed.completed', [
            'collection' => $collection,
            'count' => $count,
            'dimensions' => $this->embeddings->dimensions(),
        ], 'embed-shard');

        return $count;
    }

    /**
     * @param  list<float>  $query
     * @param  array<string,mixed>  $filters
     * @return list<array{id:string,score:float,payload:array<string,mixed>}>
     */
    public function search(string $collection, array $query, int $k = 10, array $filters = []): array
    {
        return $this->vectors->search($collection, $query, $k, $filters);
    }

    /**
     * @param  array<string,mixed>  $filters
     * @return list<array{id:string,score:float,payload:array<string,mixed>}>
     */
    public function searchByText(string $collection, string $text, int $k = 10, array $filters = []): array
    {
        $vectors = $this->embeddings->embed([$text]);
        $query = $vectors[0] ?? [];
        if (! $query) {
            return [];
        }

        return $this->search($collection, $query, $k, $filters);
    }
}
