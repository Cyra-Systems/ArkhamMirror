<?php

declare(strict_types=1);

namespace App\Frame;

use App\Frame\Contracts\Shard;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;

/**
 * Discovers and loads shard service providers from config/shattered.php.
 *
 * Mirrors the Python entry-point discovery in
 * packages/arkham-frame/arkham_frame/main.py:31-77.
 */
final class ShardManager
{
    /** @var array<string, array{provider:string, enabled:bool}> */
    private array $registry;

    public function __construct(
        private readonly Application $app,
    ) {
        /** @var array<string, array{provider:string, enabled:bool}> $registry */
        $registry = config('shattered.shards', []);
        $this->registry = $registry;
    }

    /**
     * Register every enabled shard's service provider with the app.
     * Called from FrameServiceProvider::register().
     */
    public function registerAll(): void
    {
        foreach ($this->registry as $name => $entry) {
            if (! ($entry['enabled'] ?? true)) {
                continue;
            }
            $providerClass = $entry['provider'] ?? null;
            if (! $providerClass || ! class_exists($providerClass)) {
                Log::warning('Shard provider class missing', ['shard' => $name, 'provider' => $providerClass]);

                continue;
            }
            $this->app->register($providerClass);
        }
    }

    /** @return list<string> */
    public function enabledNames(): array
    {
        return array_values(array_keys(array_filter(
            $this->registry,
            static fn (array $e): bool => $e['enabled'] ?? true,
        )));
    }

    /** @return array<string, Shard> */
    public function loaded(): array
    {
        /** @var Frame $frame */
        $frame = $this->app->make(Frame::class);

        return $frame->shards();
    }

    /**
     * Manifests for all loaded shards, suitable for /api/shards.
     *
     * @return list<array<string,mixed>>
     */
    public function manifests(): array
    {
        $out = [];
        foreach ($this->loaded() as $shard) {
            $out[] = $shard->manifest()->toArray();
        }
        usort($out, function (array $a, array $b): int {
            $oa = $a['navigation']['order'] ?? 99;
            $ob = $b['navigation']['order'] ?? 99;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }

            return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        return $out;
    }
}
