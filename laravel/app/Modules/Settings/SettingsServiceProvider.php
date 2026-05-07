<?php

declare(strict_types=1);

namespace App\Modules\Settings;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Settings\Services\SettingsService;

final class SettingsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'settings';
    }

    protected function shardClass(): string
    {
        return SettingsShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(SettingsService::class);
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('settings.page', \App\Modules\Settings\Livewire\SettingsPage::class);
        }
    }
}
