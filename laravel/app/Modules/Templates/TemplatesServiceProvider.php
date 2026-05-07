<?php

declare(strict_types=1);

namespace App\Modules\Templates;

use App\Frame\Support\ShardServiceProvider;

final class TemplatesServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'templates';
    }

    protected function shardClass(): string
    {
        return TemplatesShard::class;
    }
}