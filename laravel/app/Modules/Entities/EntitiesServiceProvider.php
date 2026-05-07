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
}