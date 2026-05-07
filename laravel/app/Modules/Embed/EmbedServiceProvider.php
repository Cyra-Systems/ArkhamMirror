<?php

declare(strict_types=1);

namespace App\Modules\Embed;

use App\Frame\Support\ShardServiceProvider;

final class EmbedServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'embed';
    }

    protected function shardClass(): string
    {
        return EmbedShard::class;
    }
}