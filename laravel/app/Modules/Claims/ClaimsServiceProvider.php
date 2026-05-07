<?php

declare(strict_types=1);

namespace App\Modules\Claims;

use App\Frame\Support\ShardServiceProvider;

final class ClaimsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'claims';
    }

    protected function shardClass(): string
    {
        return ClaimsShard::class;
    }
}