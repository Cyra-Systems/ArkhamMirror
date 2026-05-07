<?php

declare(strict_types=1);

namespace App\Modules\Credibility;

use App\Frame\Contracts\Shard;
use App\Frame\Manifest\ShardManifest;

final class CredibilityShard implements Shard
{
    public function __construct(
        private readonly ShardManifest $manifest,
    ) {}

    public function name(): string
    {
        return 'credibility';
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