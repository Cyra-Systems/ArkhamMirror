<?php

declare(strict_types=1);

namespace App\Modules\Credibility;

use App\Frame\Support\ShardServiceProvider;

final class CredibilityServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'credibility';
    }

    protected function shardClass(): string
    {
        return CredibilityShard::class;
    }
}