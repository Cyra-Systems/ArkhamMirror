<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Frame\Frame;

/**
 * All Frame services are resolved lazily via the Frame instance, so that
 * environments missing optional dependencies (e.g. no OPENAI_API_KEY) can
 * still serve health/database/workers/events without erroring on construct.
 */
final class DashboardService
{
    public function __construct(
        private readonly Frame $frame,
    ) {}

    /** @return array<string,mixed> */
    public function health(): array
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'frame' => ['ok' => true, 'version' => $this->frame->version()],
            'shards' => ['ok' => true, 'loaded' => count($this->frame->shards())],
        ];
        $allOk = collect($checks)->every(fn ($c) => $c['ok'] ?? false);

        return ['status' => $allOk ? 'ok' : 'degraded', 'checks' => $checks];
    }

    /** @return array<string,mixed> */
    public function databaseStats(): array
    {
        try {
            return ['schemas' => $this->frame->database()->getStats()];
        } catch (\Throwable $e) {
            return ['schemas' => [], 'error' => $e->getMessage()];
        }
    }

    /** @return array<string,mixed> */
    public function workerPools(): array
    {
        return [
            'pools' => $this->frame->workers()->getPoolInfo(),
            'configured' => (array) config('shattered.worker_pools', []),
        ];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function recentEvents(int $limit = 100): array
    {
        try {
            return $this->frame->events()->history(null, null, $limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** @return array<string,mixed> */
    public function llmStatus(): array
    {
        $configured = env('OPENAI_API_KEY') !== '' && env('OPENAI_API_KEY') !== null;
        $model = (string) config('shattered.llm.model');
        try {
            if ($configured) {
                $model = $this->frame->llm()->model();
            }
        } catch (\Throwable) {
            // LLM not bindable; fall back to config value.
        }

        return [
            'provider' => (string) config('shattered.llm.provider'),
            'model' => $model,
            'configured' => $configured ? 'yes' : 'no',
        ];
    }

    /** @return array{ok:bool, error?:string} */
    private function checkDatabase(): array
    {
        try {
            \DB::connection()->getPdo();

            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** @return array{ok:bool, error?:string} */
    private function checkRedis(): array
    {
        try {
            $client = \Illuminate\Support\Facades\Redis::connection();
            $pong = $client->ping();
            $ok = $pong === true || (is_string($pong) && stripos($pong, 'pong') !== false);

            return ['ok' => $ok];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
