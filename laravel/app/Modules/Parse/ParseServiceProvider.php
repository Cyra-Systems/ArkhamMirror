<?php

declare(strict_types=1);

namespace App\Modules\Parse;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Parse\Services\ParseService;
use App\Modules\Parse\Services\TextChunker;

final class ParseServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'parse';
    }

    protected function shardClass(): string
    {
        return ParseShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(TextChunker::class, fn () => new TextChunker(1200, 150));
        $this->app->singleton(ParseService::class);
    }
}
