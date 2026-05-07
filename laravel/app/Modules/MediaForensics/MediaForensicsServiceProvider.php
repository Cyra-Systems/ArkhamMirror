<?php

declare(strict_types=1);

namespace App\Modules\MediaForensics;

use App\Frame\Support\ShardServiceProvider;

final class MediaForensicsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'media-forensics';
    }

    protected function shardClass(): string
    {
        return MediaForensicsShard::class;
    }
}