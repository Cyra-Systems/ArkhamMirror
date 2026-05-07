<?php

declare(strict_types=1);

namespace App\Modules\Packets;

use App\Frame\Support\ShardServiceProvider;

final class PacketsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'packets';
    }

    protected function shardClass(): string
    {
        return PacketsShard::class;
    }
}