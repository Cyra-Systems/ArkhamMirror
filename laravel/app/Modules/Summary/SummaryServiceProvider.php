<?php

declare(strict_types=1);

namespace App\Modules\Summary;

use App\Frame\Support\ShardServiceProvider;

final class SummaryServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'summary';
    }

    protected function shardClass(): string
    {
        return SummaryShard::class;
    }
}