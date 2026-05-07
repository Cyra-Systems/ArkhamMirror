<?php

declare(strict_types=1);

namespace App\Modules\Documents;

use App\Frame\Support\ShardServiceProvider;

final class DocumentsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'documents';
    }

    protected function shardClass(): string
    {
        return DocumentsShard::class;
    }
}