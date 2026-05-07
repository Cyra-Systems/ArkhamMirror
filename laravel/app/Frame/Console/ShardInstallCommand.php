<?php

declare(strict_types=1);

namespace App\Frame\Console;

use Illuminate\Console\Command;

final class ShardInstallCommand extends Command
{
    protected $signature = 'shard:install {name? : Shard name (or omit with --all)} {--all : Install all enabled shards}';

    protected $description = 'Run per-shard migrations';

    public function handle(): int
    {
        if ($this->option('all')) {
            $this->call('migrate', ['--force' => true]);

            return self::SUCCESS;
        }
        $name = (string) $this->argument('name');
        if ($name === '') {
            $this->error('Provide a shard name or use --all.');

            return self::FAILURE;
        }
        $path = base_path("app/Modules/{$this->studly($name)}/database/migrations");
        if (! is_dir($path)) {
            $this->error("No migrations dir for {$name}: {$path}");

            return self::FAILURE;
        }
        $this->call('migrate', ['--path' => $this->relative($path), '--force' => true]);

        return self::SUCCESS;
    }

    private function studly(string $name): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $name)));
    }

    private function relative(string $absPath): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;
        if (str_starts_with($absPath, $base)) {
            return substr($absPath, strlen($base));
        }

        return $absPath;
    }
}
