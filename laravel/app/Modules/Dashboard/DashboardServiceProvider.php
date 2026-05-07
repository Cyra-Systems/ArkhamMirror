<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Dashboard\Services\DashboardService;

final class DashboardServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'dashboard';
    }

    protected function shardClass(): string
    {
        return DashboardShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(DashboardService::class);
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('dashboard.home', \App\Modules\Dashboard\Livewire\HomePage::class);
            \Livewire\Livewire::component('dashboard.dashboard', \App\Modules\Dashboard\Livewire\DashboardPage::class);
            \Livewire\Livewire::component('dashboard.generic', \App\Modules\Dashboard\Livewire\GenericShardPage::class);
        }
    }
}
