<?php

declare(strict_types=1);

namespace App\Modules\Provenance;

use App\Frame\Frame;
use App\Frame\Support\ShardServiceProvider;
use App\Modules\Provenance\Models\LineageEvent;

final class ProvenanceServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'provenance';
    }

    protected function shardClass(): string
    {
        return ProvenanceShard::class;
    }

    protected function bootShard(Frame $frame, \App\Frame\Contracts\Shard $shard): void
    {
        // Subscribe to a curated set of pipeline events to build a lineage record.
        $patterns = [
            'documents.*',
            'parse.*',
            'embed.*',
            'ocr.*',
            'ach.*',
            'summary.*',
            'export.*',
        ];
        foreach ($patterns as $p) {
            $frame->events()->subscribe($p, function (string $type, array $payload, string $source) {
                try {
                    LineageEvent::create([
                        'subject_type' => (string) ($payload['subject_type'] ?? 'event'),
                        'subject_id' => (string) ($payload['document_id'] ?? $payload['matrix_id']
                            ?? $payload['summary_id'] ?? $payload['subject_id'] ?? ''),
                        'event_type' => $type,
                        'inputs' => null,
                        'outputs' => $payload,
                        'source' => $source,
                        'occurred_at' => now(),
                    ]);
                } catch (\Throwable) {
                    // best-effort: never let provenance recording break the pipeline
                }
            });
        }
    }
}
