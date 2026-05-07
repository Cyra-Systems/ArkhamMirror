<?php

declare(strict_types=1);

namespace App\Modules\Settings;

use App\Frame\Support\ShardServiceProvider;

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
}