<?php

declare(strict_types=1);

namespace App\Modules\Graph;

use App\Frame\Support\ShardServiceProvider;

final class GraphServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'graph';
    }

    protected function shardClass(): string
    {
        return GraphShard::class;
    }
}