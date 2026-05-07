<?php

declare(strict_types=1);

namespace App\Frame\Console;

use App\Frame\Frame;
use App\Frame\ShardManager;
use Illuminate\Console\Command;

final class ShardListCommand extends Command
{
    protected $signature = 'shard:list';

    protected $description = 'List all registered shards';

    public function handle(Frame $frame, ShardManager $manager): int
    {
        $rows = [];
        foreach ($frame->shards() as $name => $shard) {
            $m = $shard->manifest();
            $nav = $m->navigation;
            $rows[] = [
                $name,
                $shard->version(),
                $nav?->category ?? '-',
                $nav?->order ?? '-',
                $nav?->route ?? '-',
            ];
        }
        usort($rows, static fn ($a, $b) => ($a[2] === $b[2]) ? ($a[3] <=> $b[3]) : strcmp((string) $a[2], (string) $b[2]));

        $this->table(['name', 'version', 'category', 'order', 'route'], $rows);
        $this->info('Enabled in config: '.implode(', ', $manager->enabledNames()));

        return self::SUCCESS;
    }
}
