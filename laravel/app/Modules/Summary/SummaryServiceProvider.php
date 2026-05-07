<?php

declare(strict_types=1);

namespace App\Modules\Summary;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Summary\Services\SummaryService;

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

    public function register(): void
    {
        parent::register();
        $this->app->singleton(SummaryService::class);
    }
}
