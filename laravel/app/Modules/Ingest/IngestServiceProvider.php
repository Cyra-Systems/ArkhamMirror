<?php

declare(strict_types=1);

namespace App\Modules\Ingest;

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
}