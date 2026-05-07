<?php

declare(strict_types=1);

namespace App\Modules\Timeline;

use App\Frame\Support\ShardServiceProvider;

final class TimelineServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'timeline';
    }

    protected function shardClass(): string
    {
        return TimelineShard::class;
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('timeline.page', \App\Modules\Timeline\Livewire\TimelinePage::class);
        }
    }
}