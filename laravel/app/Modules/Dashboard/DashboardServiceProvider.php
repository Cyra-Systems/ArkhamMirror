<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Frame\Support\ShardServiceProvider;

final class DashboardServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'dashboard';
    }

    protected function shardClass(): string
    {
        return DashboardShard::class;
    }
}