<?php

declare(strict_types=1);

namespace App\Modules\Letters;

use App\Frame\Support\ShardServiceProvider;

final class LettersServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'letters';
    }

    protected function shardClass(): string
    {
        return LettersShard::class;
    }
}