<?php

declare(strict_types=1);

namespace App\Frame\Console;

use App\Frame\Frame;
use Illuminate\Console\Command;

final class ShardManifestCommand extends Command
{
    protected $signature = 'shard:manifest {name? : Shard name (omit for all)}';

    protected $description = 'Dump a shard manifest as JSON';

    public function handle(Frame $frame): int
    {
        $name = (string) $this->argument('name');
        if ($name === '') {
            $out = [];
            foreach ($frame->shards() as $n => $shard) {
                $out[$n] = $shard->manifest()->toArray();
            }
            $this->line(json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }
        $shard = $frame->shard($name);
        if (! $shard) {
            $this->error("No such shard: {$name}");

            return self::FAILURE;
        }
        $this->line(json_encode($shard->manifest()->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
