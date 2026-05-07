<?php

declare(strict_types=1);

namespace App\Modules\Provenance;

use App\Frame\Support\ShardServiceProvider;

final class ProvenanceServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'provenance';
    }

    protected function shardClass(): string
    {
        return ProvenanceShard::class;
    }
}