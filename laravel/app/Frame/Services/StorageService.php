<?php

declare(strict_types=1);

namespace App\Frame\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Simple wrapper over Laravel's filesystem. Each shard gets a "{shard}" subdir
 * under the configured disk; file operations are scoped to that subdir.
 */
final class StorageService
{
    public function __construct(
        private readonly string $disk = 'local',
    ) {}

    public function disk(): Filesystem
    {
        return Storage::disk($this->disk);
    }

    public function shardPath(string $shard, string $relative): string
    {
        $relative = ltrim($relative, '/');

        return "shards/{$shard}/{$relative}";
    }
}
