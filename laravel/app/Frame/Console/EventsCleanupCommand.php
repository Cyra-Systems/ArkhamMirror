<?php

declare(strict_types=1);

namespace App\Frame\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class EventsCleanupCommand extends Command
{
    protected $signature = 'events:cleanup {--days=30 : Retain events younger than this} {--keep=1000 : Always keep this many most-recent rows}';

    protected $description = 'Trim arkham_frame.events to match retention policy';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $keep = max(0, (int) $this->option('keep'));

        try {
            $cutoff = now()->subDays($days);
            $totalBefore = DB::table('arkham_frame.events')->count();

            // Identify the row IDs we want to keep (most recent --keep)
            $keepIds = DB::table('arkham_frame.events')
                ->orderByDesc('created_at')->limit($keep)->pluck('id');

            $deleted = DB::table('arkham_frame.events')
                ->where('created_at', '<', $cutoff)
                ->whereNotIn('id', $keepIds)
                ->delete();

            $this->info("Deleted {$deleted} of {$totalBefore} events older than {$days} days (preserving the {$keep} most recent).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('events:cleanup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
