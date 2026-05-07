<?php

declare(strict_types=1);

namespace App\Modules\Ingest;

use App\Frame\Frame;
use App\Frame\Support\ShardServiceProvider;

final class IngestServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'ingest';
    }

    protected function shardClass(): string
    {
        return IngestShard::class;
    }

    protected function bootShard(Frame $frame, \App\Frame\Contracts\Shard $shard): void
    {
        // When a document is uploaded, kick off the parse + embed pipeline.
        $frame->events()->subscribe('documents.uploaded', function (string $type, array $payload) {
            if (! isset($payload['document_id'])) {
                return;
            }
            \App\Modules\Ingest\Jobs\ProcessDocumentJob::dispatch((string) $payload['document_id']);
        });
    }
}
