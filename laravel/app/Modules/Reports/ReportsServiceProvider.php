<?php

declare(strict_types=1);

namespace App\Modules\Reports;

use App\Frame\Support\ShardServiceProvider;

final class ReportsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'reports';
    }

    protected function shardClass(): string
    {
        return ReportsShard::class;
    }
}