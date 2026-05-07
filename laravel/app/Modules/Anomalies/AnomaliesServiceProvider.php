<?php

declare(strict_types=1);

namespace App\Modules\Anomalies;

use App\Frame\Support\ShardServiceProvider;

final class AnomaliesServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'anomalies';
    }

    protected function shardClass(): string
    {
        return AnomaliesShard::class;
    }
}