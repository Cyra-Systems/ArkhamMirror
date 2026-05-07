<?php

declare(strict_types=1);

namespace App\Modules\Parse;

use App\Frame\Support\ShardServiceProvider;

final class ParseServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'parse';
    }

    protected function shardClass(): string
    {
        return ParseShard::class;
    }
}