<?php

declare(strict_types=1);

namespace App\Frame\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Drops every arkham_* schema and re-runs migrations + seeders.
 *
 * Hard destructive: refuses to run without --force, and only on Postgres.
 */
final class FrameResetCommand extends Command
{
    protected $signature = 'frame:reset {--force : Required to actually run} {--no-seed : Skip seeders}';

    protected $description = 'Drop every arkham_* schema and re-run migrations';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Refusing to run without --force.');

            return self::FAILURE;
        }
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->error('frame:reset requires the pgsql connection.');

            return self::FAILURE;
        }
        $this->warn('This will DROP every arkham_* schema and re-create it.');

        $rows = DB::select("SELECT nspname FROM pg_namespace WHERE nspname LIKE 'arkham_%'");
        foreach ($rows as $r) {
            $schema = (string) $r->nspname;
            $this->line("  drop schema {$schema}");
            DB::statement('DROP SCHEMA IF EXISTS '.$this->quoteIdentifier($schema).' CASCADE');
        }

        $this->call('migrate:reset', ['--force' => true]);
        $this->call('migrate', ['--force' => true]);
        if (! $this->option('no-seed')) {
            $this->call('db:seed', ['--force' => true]);
        }

        $this->info('Frame reset complete.');

        return self::SUCCESS;
    }

    private function quoteIdentifier(string $name): string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException("Unsafe identifier: {$name}");
        }

        return $name;
    }
}
