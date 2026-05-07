<?php

declare(strict_types=1);

namespace App\Modules\Documents;

use App\Frame\Contracts\Shard;
use App\Frame\Manifest\ShardManifest;

final class DocumentsShard implements Shard
{
    public function __construct(
        private readonly ShardManifest $manifest,
    ) {}

    public function name(): string
    {
        return 'documents';
    }

    public function version(): string
    {
        return $this->manifest->version();
    }

    public function description(): string
    {
        return $this->manifest->description();
    }

    public function manifest(): ShardManifest
    {
        return $this->manifest;
    }
}