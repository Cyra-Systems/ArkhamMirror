<?php

declare(strict_types=1);

namespace App\Frame\Console;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\VectorStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class VectorsReembedCommand extends Command
{
    protected $signature = 'vectors:reembed {collection}';

    protected $description = 'Re-embed all vectors in a collection using the current EmbeddingProvider';

    public function handle(VectorStore $store, EmbeddingProvider $provider): int
    {
        $collection = (string) $this->argument('collection');
        if (! $store->hasCollection($collection)) {
            $this->error("No such collection: {$collection}");

            return self::FAILURE;
        }
        $count = 0;
        DB::table('arkham_vectors.embeddings')
            ->where('collection', $collection)
            ->orderBy('id')
            ->chunk(100, function ($chunk) use ($store, $provider, $collection, &$count) {
                $points = [];
                $texts = [];
                foreach ($chunk as $row) {
                    $payload = is_string($row->payload) ? (json_decode($row->payload, true) ?: []) : (array) $row->payload;
                    $text = (string) ($payload['text'] ?? $payload['content'] ?? '');
                    if ($text === '') {
                        continue;
                    }
                    $points[(string) $row->id] = $payload;
                    $texts[(string) $row->id] = $text;
                }
                if (! $texts) {
                    return;
                }
                $vectors = $provider->embed(array_values($texts));
                $i = 0;
                $upserts = [];
                foreach ($texts as $id => $_t) {
                    $upserts[] = [
                        'id' => $id,
                        'embedding' => $vectors[$i] ?? [],
                        'payload' => $points[$id] ?? [],
                    ];
                    $i++;
                }
                $count += $store->upsert($collection, $upserts);
            });

        $this->info("Re-embedded {$count} vectors in {$collection}.");

        return self::SUCCESS;
    }
}
