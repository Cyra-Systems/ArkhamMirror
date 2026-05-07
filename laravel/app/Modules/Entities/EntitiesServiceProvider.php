<?php

declare(strict_types=1);

namespace App\Modules\Entities;

use App\Frame\Support\ShardServiceProvider;

final class EntitiesServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'entities';
    }

    protected function shardClass(): string
    {
        return EntitiesShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(\App\Modules\Entities\Services\EntityExtractor::class);
    }

    protected function bootShard(\App\Frame\Frame $frame, \App\Frame\Contracts\Shard $shard): void
    {
        // Auto-extract entities when a document is processed (parse → embed
        // pipeline emits documents.processed). The job goes onto the `llm`
        // queue so it doesn't block the parse path.
        $frame->events()->subscribe('documents.processed', function (string $type, array $payload) {
            if (! empty($payload['document_id'])) {
                \App\Modules\Entities\Jobs\ExtractEntitiesJob::dispatch((string) $payload['document_id']);
            }
        });
    }
}