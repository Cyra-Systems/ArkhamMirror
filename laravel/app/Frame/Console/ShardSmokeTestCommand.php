<?php

declare(strict_types=1);

namespace App\Frame\Console;

use App\Frame\Frame;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * End-to-end smoke test: hits the /api/{shard}/health endpoint of every
 * registered shard plus the Frame's /api/health and /api/shards endpoints.
 * Exits non-zero on any failure.
 *
 * Usage:
 *   php artisan shard:smoke-test
 *   php artisan shard:smoke-test --base=http://localhost:8100
 */
final class ShardSmokeTestCommand extends Command
{
    protected $signature = 'shard:smoke-test {--base= : Base URL (default: APP_URL)}';

    protected $description = 'Run a health-endpoint smoke test against every loaded shard';

    public function handle(Frame $frame): int
    {
        $base = (string) ($this->option('base') ?: rtrim((string) config('app.url'), '/'));
        if ($base === '') {
            $this->error('No base URL — pass --base or set APP_URL.');

            return self::FAILURE;
        }

        $this->info("Smoke testing against {$base}");

        $failures = 0;
        // Frame endpoints
        foreach (['/api/health', '/api/shards', '/healthz'] as $path) {
            if (! $this->probe($base.$path)) {
                $failures++;
            }
        }

        foreach ($frame->shards() as $name => $shard) {
            $url = $base.'/api/'.$name.'/health';
            if (! $this->probe($url, $name)) {
                $failures++;
            }
        }

        if ($failures > 0) {
            $this->error("{$failures} smoke checks failed.");

            return self::FAILURE;
        }
        $this->info('All smoke checks passed.');

        return self::SUCCESS;
    }

    private function probe(string $url, string $label = ''): bool
    {
        try {
            $resp = Http::timeout(5)->get($url);
            $ok = $resp->successful();
            $tag = $label ? str_pad("[{$label}]", 22) : '';
            $this->line(sprintf('  %s %s %d', $ok ? '✓' : '✗', $tag.' '.$url, $resp->status()));

            return $ok;
        } catch (\Throwable $e) {
            $this->line('  ✗ '.($label ? "[{$label}] " : '').$url.' — '.$e->getMessage());

            return false;
        }
    }
}
