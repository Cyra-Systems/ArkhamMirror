<?php

declare(strict_types=1);

namespace App\Frame;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\LlmProvider;
use App\Frame\Contracts\OcrProvider;
use App\Frame\Contracts\Shard;
use App\Frame\Contracts\VectorStore;
use App\Frame\Services\DatabaseService;
use App\Frame\Services\StorageService;
use App\Frame\Services\WorkerService;
use Illuminate\Contracts\Container\Container;

/**
 * The Frame — central orchestrator that shards depend on.
 *
 * Mirrors packages/arkham-frame/arkham_frame/frame.py.
 *
 * Shards receive a Frame instance during initialize() and use it to access
 * services (database, vectors, llm, embeddings, events, workers, storage, ocr).
 */
final class Frame
{
    /** @var array<string,Shard> */
    private array $shards = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    public function database(): DatabaseService
    {
        return $this->container->make(DatabaseService::class);
    }

    public function vectors(): VectorStore
    {
        return $this->container->make(VectorStore::class);
    }

    public function embeddings(): EmbeddingProvider
    {
        return $this->container->make(EmbeddingProvider::class);
    }

    public function llm(): LlmProvider
    {
        return $this->container->make(LlmProvider::class);
    }

    public function ocr(): OcrProvider
    {
        return $this->container->make(OcrProvider::class);
    }

    public function events(): EventBus
    {
        return $this->container->make(EventBus::class);
    }

    public function workers(): WorkerService
    {
        return $this->container->make(WorkerService::class);
    }

    public function storage(): StorageService
    {
        return $this->container->make(StorageService::class);
    }

    public function register(Shard $shard): void
    {
        $this->shards[$shard->name()] = $shard;
    }

    /** @return array<string,Shard> */
    public function shards(): array
    {
        return $this->shards;
    }

    public function shard(string $name): ?Shard
    {
        return $this->shards[$name] ?? null;
    }

    public function version(): string
    {
        return (string) config('shattered.frame_version', '0.1.0');
    }
}
