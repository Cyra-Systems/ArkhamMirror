<?php

declare(strict_types=1);

namespace App\Modules\Export;

use App\Frame\Support\ShardServiceProvider;

final class ExportServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'export';
    }

    protected function shardClass(): string
    {
        return ExportShard::class;
    }
}