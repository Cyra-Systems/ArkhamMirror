<?php

declare(strict_types=1);

namespace App\Modules\Ach;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Ach\Services\AchScorer;
use App\Modules\Ach\Services\MatrixService;

final class AchServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'ach';
    }

    protected function shardClass(): string
    {
        return AchShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(AchScorer::class);
        $this->app->singleton(MatrixService::class);
        $this->app->singleton(\App\Modules\Ach\Services\AchAiService::class);
        $this->app->singleton(\App\Modules\Ach\Services\AchAnalytics::class);
        $this->app->singleton(\App\Modules\Ach\Services\PremortemService::class);
        $this->app->singleton(\App\Modules\Ach\Services\ScenarioTreeService::class);
        $this->app->singleton(\App\Modules\Ach\Services\AchReportService::class);
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('ach.matrix-list', \App\Modules\Ach\Livewire\MatrixListPage::class);
            \Livewire\Livewire::component('ach.matrix-detail', \App\Modules\Ach\Livewire\MatrixDetailPage::class);
        }
    }
}
