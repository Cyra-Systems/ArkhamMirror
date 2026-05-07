<?php

declare(strict_types=1);

namespace App\Frame\Support;

use App\Frame\Contracts\Shard;
use App\Frame\Frame;
use App\Frame\ManifestLoader;
use App\Frame\Manifest\ShardManifest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ShardServiceProvider extends ServiceProvider
{
    abstract protected function moduleDir(): string;

    abstract protected function shardName(): string;

    abstract protected function shardClass(): string;

    public function register(): void
    {
        $this->app->singleton($this->shardClass(), function () {
            $manifest = $this->loadManifest();
            $class = $this->shardClass();

            return new $class($manifest);
        });
    }

    public function boot(): void
    {
        /** @var Frame $frame */
        $frame = $this->app->make(Frame::class);
        /** @var Shard $shard */
        $shard = $this->app->make($this->shardClass());

        $frame->register($shard);

        $this->loadRoutes();
        $this->loadMigrations();
        $this->loadViews();
        $this->loadLivewireComponents();

        $this->bootShard($frame, $shard);
    }

    /**
     * Subclasses override this to set up event subscriptions, scheduled tasks,
     * gates, etc. Runs once on every app boot.
     */
    protected function bootShard(Frame $frame, Shard $shard): void
    {
        // no-op by default
    }

    protected function loadManifest(): ShardManifest
    {
        $loader = $this->app->make(ManifestLoader::class);
        $path = $this->moduleDir().DIRECTORY_SEPARATOR.'manifest.yaml';

        return $loader->load($path);
    }

    protected function loadRoutes(): void
    {
        $api = $this->moduleDir().DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'api.php';
        if (is_file($api)) {
            Route::prefix("api/{$this->shardName()}")
                ->middleware(['api'])
                ->group($api);
        }
        $web = $this->moduleDir().DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'web.php';
        if (is_file($web)) {
            Route::middleware(['web'])->group($web);
        }
    }

    protected function loadMigrations(): void
    {
        $dir = $this->moduleDir().DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
        if (is_dir($dir)) {
            $this->loadMigrationsFrom($dir);
        }
    }

    protected function loadViews(): void
    {
        $dir = $this->moduleDir().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
        if (is_dir($dir)) {
            $this->loadViewsFrom($dir, $this->shardName());
        }
    }

    protected function loadLivewireComponents(): void
    {
        // Subclasses register their Livewire components here.
    }
}
