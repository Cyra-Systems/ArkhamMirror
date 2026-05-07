<?php

declare(strict_types=1);

namespace App\Modules\Search;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Search\Services\SearchService;

final class SearchServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'search';
    }

    protected function shardClass(): string
    {
        return SearchShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(SearchService::class);
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('search.page', \App\Modules\Search\Livewire\SearchPage::class);
        }
    }
}
