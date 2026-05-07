<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

/**
 * Minimal contract every shard satisfies.
 *
 * The Python ABC's initialize()/shutdown() lifecycle has been replaced by
 * idiomatic Laravel patterns:
 *   - schema creation: per-module migrations
 *   - event subscriptions / scheduled tasks: ShardServiceProvider::bootShard()
 */
interface Shard
{
    public function name(): string;

    public function version(): string;

    public function description(): string;

    public function manifest(): ShardManifest;
}
