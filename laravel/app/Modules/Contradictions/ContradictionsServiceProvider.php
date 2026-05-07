<?php

declare(strict_types=1);

namespace App\Modules\Contradictions;

use App\Frame\Support\ShardServiceProvider;

final class ContradictionsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'contradictions';
    }

    protected function shardClass(): string
    {
        return ContradictionsShard::class;
    }
}