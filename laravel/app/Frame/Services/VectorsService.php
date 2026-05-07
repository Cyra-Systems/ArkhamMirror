<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Contracts\VectorStore;
use Illuminate\Support\Facades\DB;

/**
 * Pgvector-backed vector store. Mirrors the Python VectorsService at
 * packages/arkham-frame/arkham_frame/services/vectors.py — the SQL is
 * the same; only the surrounding code is PHP.
 */
final class VectorsService implements VectorStore
{
    private const METRICS = ['cosine' => 'vector_cosine_ops', 'euclidean' => 'vector_l2_ops', 'dot' => 'vector_ip_ops'];

    public function createCollection(string $name, int $dimensions, string $metric = 'cosine', int $lists = 100, int $probes = 10): void
    {
        if (! isset(self::METRICS[$metric])) {
            throw new \InvalidArgumentException("Unsupported metric: {$metric}");
        }

        DB::table('arkham_vectors.collections')->updateOrInsert(
            ['name' => $name],
            [
                'vector_size' => $dimensions,
                'distance_metric' => $metric,
                'index_type' => 'ivfflat',
                'lists' => $lists,
                'probes' => $probes,
                'created_at' => now(),
            ],
        );

        $idx = 'idx_ivfflat_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name);
        $ops = self::METRICS[$metric];
        DB::statement(
            "CREATE INDEX IF NOT EXISTS {$idx} ON arkham_vectors.embeddings ".
            "USING ivfflat (embedding {$ops}) WITH (lists = ?) WHERE collection = ?",
            [$lists, $name],
        );
    }

    public function dropCollection(string $name): void
    {
        DB::table('arkham_vectors.embeddings')->where('collection', $name)->delete();
        DB::table('arkham_vectors.collections')->where('name', $name)->delete();
        $idx = 'idx_ivfflat_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name);
        DB::statement("DROP INDEX IF EXISTS arkham_vectors.{$idx}");
    }

    public function hasCollection(string $name): bool
    {
        return DB::table('arkham_vectors.collections')->where('name', $name)->exists();
    }

    public function upsert(string $collection, array $points): int
    {
        $count = 0;
        foreach ($points as $p) {
            $vec = $this->encodeVector($p['embedding']);
            $payload = json_encode($p['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            DB::statement(
                'INSERT INTO arkham_vectors.embeddings (id, collection, embedding, payload, created_at, updated_at) '.
                'VALUES (?, ?, ?::vector, ?::jsonb, NOW(), NOW()) '.
                'ON CONFLICT (id) DO UPDATE SET '.
                '  collection = EXCLUDED.collection, '.
                '  embedding = EXCLUDED.embedding, '.
                '  payload = EXCLUDED.payload, '.
                '  updated_at = NOW()',
                [(string) $p['id'], $collection, $vec, $payload],
            );
            $count++;
        }

        DB::table('arkham_vectors.collections')
            ->where('name', $collection)
            ->update(['vector_count' => DB::raw('COALESCE(vector_count, 0) + '.(int) $count)]);

        return $count;
    }

    public function delete(string $collection, string $id): bool
    {
        $deleted = DB::table('arkham_vectors.embeddings')
            ->where('collection', $collection)
            ->where('id', $id)
            ->delete();

        return $deleted > 0;
    }

    public function search(string $collection, array $query, int $k = 10, array $filters = []): array
    {
        $info = DB::table('arkham_vectors.collections')->where('name', $collection)->first();
        $metric = (string) ($info->distance_metric ?? 'cosine');
        $probes = (int) ($info->probes ?? 10);
        DB::statement('SET LOCAL ivfflat.probes = '.$probes);

        $op = match ($metric) {
            'cosine' => '<=>',
            'euclidean' => '<->',
            'dot' => '<#>',
            default => '<=>',
        };

        $vec = $this->encodeVector($query);

        $bindings = [$collection, $vec];
        $where = ['collection = ?'];
        foreach ($filters as $key => $value) {
            $where[] = 'payload->>? = ?';
            $bindings[] = (string) $key;
            $bindings[] = (string) $value;
        }

        // Append the order-by + limit bindings
        $bindings[] = $vec;
        $bindings[] = $k;

        $sql = 'SELECT id, payload, embedding '.$op.' ?::vector AS distance '.
               'FROM arkham_vectors.embeddings WHERE '.implode(' AND ', $where).' '.
               'ORDER BY embedding '.$op.' ?::vector ASC LIMIT ?';

        // Adjust binding order: WHERE bindings come first, then distance vec then limit.
        // We constructed bindings as [coll, distance_vec, ...filters..., distance_vec, k] — fix order:
        $orderedBindings = [$collection];
        $bindIndex = 1;
        foreach ($filters as $key => $value) {
            $orderedBindings[] = (string) $key;
            $orderedBindings[] = (string) $value;
        }
        $orderedBindings[] = $vec;   // SELECT distance
        $orderedBindings[] = $vec;   // ORDER BY
        $orderedBindings[] = $k;

        // Rewrite SQL to put distance vec in SELECT first
        $sql = 'SELECT id, payload, (embedding '.$op.' ?::vector) AS distance '.
               'FROM arkham_vectors.embeddings WHERE '.implode(' AND ', $where).' '.
               'ORDER BY (embedding '.$op.' ?::vector) ASC LIMIT ?';

        $orderedBindings = [$vec, $collection];
        foreach ($filters as $key => $value) {
            $orderedBindings[] = (string) $key;
            $orderedBindings[] = (string) $value;
        }
        $orderedBindings[] = $vec;
        $orderedBindings[] = $k;

        $rows = DB::select($sql, $orderedBindings);

        $hits = [];
        foreach ($rows as $r) {
            $distance = (float) $r->distance;
            $score = match ($metric) {
                'cosine' => 1.0 - $distance,
                'dot' => -$distance,
                default => 1.0 / (1.0 + $distance),
            };
            $payload = is_string($r->payload) ? (json_decode($r->payload, true) ?: []) : (array) $r->payload;
            $hits[] = [
                'id' => (string) $r->id,
                'score' => $score,
                'payload' => $payload,
            ];
        }

        return $hits;
    }

    public function count(string $collection): int
    {
        return (int) DB::table('arkham_vectors.embeddings')->where('collection', $collection)->count();
    }

    public function reindex(string $collection): void
    {
        $idx = 'idx_ivfflat_'.preg_replace('/[^A-Za-z0-9_]/', '_', $collection);
        DB::statement("REINDEX INDEX arkham_vectors.{$idx}");
        DB::table('arkham_vectors.collections')->where('name', $collection)->update(['last_reindex' => now()]);
    }

    /**
     * pgvector accepts text in the form '[0.1,0.2,...]' and casts to ::vector.
     *
     * @param  list<float>  $vector
     */
    private function encodeVector(array $vector): string
    {
        return '['.implode(',', array_map(static fn ($x) => (string) (float) $x, $vector)).']';
    }
}
