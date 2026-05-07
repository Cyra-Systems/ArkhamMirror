<?php

declare(strict_types=1);

namespace App\Modules\Ocr;

use App\Frame\Support\ShardServiceProvider;

final class OcrServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'ocr';
    }

    protected function shardClass(): string
    {
        return OcrShard::class;
    }
}
