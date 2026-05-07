<?php

declare(strict_types=1);

namespace App\Modules\Projects;

use App\Frame\Support\ShardServiceProvider;

final class ProjectsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'projects';
    }

    protected function shardClass(): string
    {
        return ProjectsShard::class;
    }
}