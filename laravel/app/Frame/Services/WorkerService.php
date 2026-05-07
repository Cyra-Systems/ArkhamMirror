<?php

declare(strict_types=1);

namespace App\Frame\Services;

use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Thin facade over the Laravel queue, providing a per-pool API
 * that mirrors the Python WorkerService.
 *
 * Pools map 1:1 to Laravel queue names. Scaling is via container
 * replicas in compose (docker compose up --scale queue-{pool}=N).
 */
final class WorkerService
{
    public function __construct(
        private readonly Dispatcher $bus,
    ) {}

    /**
     * Dispatch a queueable job class onto a named pool.
     *
     * The job class must be a Laravel queueable Job; payload is passed to
     * its constructor.
     *
     * @param  array<int|string,mixed>  $constructorArgs
     */
    public function dispatch(string $pool, string $jobClass, array $constructorArgs = []): void
    {
        if (! class_exists($jobClass)) {
            throw new \InvalidArgumentException("Job class not found: {$jobClass}");
        }
        /** @var object $job */
        $job = new $jobClass(...$constructorArgs);
        if (method_exists($job, 'onQueue')) {
            $job->onQueue($pool);
        }
        $this->bus->dispatch($job);
    }

    /**
     * @return array<string, array{pending:int, reserved:int, delayed:int}>
     */
    public function getPoolInfo(): array
    {
        /** @var array<string,int> $pools */
        $pools = config('shattered.worker_pools', []);
        $out = [];
        foreach ($pools as $pool => $_concurrency) {
            $out[$pool] = [
                'pending' => $this->queueDepth($pool),
                'reserved' => 0,   // visible via Horizon
                'delayed' => 0,
            ];
        }

        return $out;
    }

    private function queueDepth(string $pool): int
    {
        try {
            /** @var \Illuminate\Contracts\Queue\Queue $q */
            $q = app('queue')->connection();
            $size = $q->size($pool);

            return is_int($size) ? $size : (int) $size;
        } catch (\Throwable) {
            return 0;
        }
    }
}
