<?php

declare(strict_types=1);

namespace App\Modules\Patterns;

use App\Frame\Support\ShardServiceProvider;

final class PatternsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'patterns';
    }

    protected function shardClass(): string
    {
        return PatternsShard::class;
    }
}