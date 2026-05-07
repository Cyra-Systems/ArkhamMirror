<?php

declare(strict_types=1);

namespace App\Frame\Console;

use App\Frame\Services\StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ExportsCleanupCommand extends Command
{
    protected $signature = 'exports:cleanup {--days=30 : Delete exports older than this}';

    protected $description = 'Remove old export artifacts (DB rows + storage files)';

    public function handle(StorageService $storage): int
    {
        $days = max(1, (int) $this->option('days'));
        try {
            $cutoff = now()->subDays($days);
            $rows = DB::table('arkham_export.exports')->where('created_at', '<', $cutoff)->get();
            $count = 0;
            foreach ($rows as $row) {
                if (! empty($row->storage_path)) {
                    try {
                        $storage->disk()->delete((string) $row->storage_path);
                    } catch (\Throwable) {
                        // best-effort
                    }
                }
                DB::table('arkham_export.exports')->where('id', $row->id)->delete();
                $count++;
            }
            $this->info("Removed {$count} export rows older than {$days} days.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('exports:cleanup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
