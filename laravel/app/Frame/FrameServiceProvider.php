<?php

declare(strict_types=1);

namespace App\Frame;

use App\Frame\Console\ShardInstallCommand;
use App\Frame\Console\ShardListCommand;
use App\Frame\Console\ShardManifestCommand;
use App\Frame\Console\ShardSmokeTestCommand;
use App\Frame\Console\VectorsReembedCommand;
use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\EventBus as EventBusContract;
use App\Frame\Contracts\LlmProvider;
use App\Frame\Contracts\OcrProvider;
use App\Frame\Contracts\VectorStore;
use App\Frame\Services\DatabaseService;
use App\Frame\Services\EmbeddingsService;
use App\Frame\Services\EventBus;
use App\Frame\Services\LlmService;
use App\Frame\Services\OcrService;
use App\Frame\Services\StorageService;
use App\Frame\Services\VectorsService;
use App\Frame\Services\WorkerService;
use Aws\Textract\TextractClient;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use OpenAI\Contracts\ClientContract as OpenAIClientContract;

final class FrameServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/shattered.php',
            'shattered'
        );

        // Frame core — singletons
        $this->app->singleton(ManifestLoader::class);
        $this->app->singleton(ShardManager::class);
        $this->app->singleton(Frame::class, fn ($app) => new Frame($app));

        // Services
        $this->app->singleton(DatabaseService::class);
        $this->app->singleton(VectorStore::class, VectorsService::class);
        $this->app->singleton(VectorsService::class);

        $this->app->singleton(EmbeddingProvider::class, function ($app): EmbeddingsService {
            $cfg = config('shattered.embeddings');

            return new EmbeddingsService(
                client: $app->make(OpenAIClientContract::class),
                model: (string) $cfg['model'],
                dimensions: (int) $cfg['dimensions'],
                batchSize: (int) ($cfg['batch_size'] ?? 64),
                cacheTtl: (int) ($cfg['cache_ttl'] ?? 60 * 60 * 24 * 30),
            );
        });
        $this->app->singleton(EmbeddingsService::class, fn ($app) => $app->make(EmbeddingProvider::class));

        $this->app->singleton(LlmProvider::class, function ($app): LlmService {
            $cfg = config('shattered.llm');

            return new LlmService(
                client: $app->make(OpenAIClientContract::class),
                model: (string) $cfg['model'],
                maxTokens: (int) $cfg['max_tokens'],
            );
        });
        $this->app->singleton(LlmService::class, fn ($app) => $app->make(LlmProvider::class));

        $this->app->singleton(OcrProvider::class, function ($app): OcrService {
            $client = new TextractClient([
                'version' => 'latest',
                'region' => (string) env('AWS_DEFAULT_REGION', 'us-east-1'),
                'credentials' => [
                    'key' => (string) env('AWS_ACCESS_KEY_ID', ''),
                    'secret' => (string) env('AWS_SECRET_ACCESS_KEY', ''),
                ],
            ]);

            return new OcrService($client);
        });

        $this->app->singleton(EventBusContract::class, EventBus::class);
        $this->app->singleton(EventBus::class);

        $this->app->singleton(WorkerService::class, fn ($app) => new WorkerService($app->make(Dispatcher::class)));
        $this->app->singleton(StorageService::class, fn () => new StorageService((string) config('filesystems.default', 'local')));
        $this->app->singleton(\App\Frame\Services\OpenApiBuilder::class);

        // Discover and register shard providers (each may add bindings of its own)
        $this->app->make(ShardManager::class)->registerAll();
    }

    public function boot(): void
    {
        $this->commands([
            ShardListCommand::class,
            ShardInstallCommand::class,
            ShardManifestCommand::class,
            ShardSmokeTestCommand::class,
            VectorsReembedCommand::class,
            \App\Frame\Console\FrameResetCommand::class,
            \App\Frame\Console\EventsCleanupCommand::class,
            \App\Frame\Console\ExportsCleanupCommand::class,
        ]);

        $this->registerCoreApi();
    }

    private function registerCoreApi(): void
    {
        Route::middleware(['api'])->prefix('api')->group(function () {
            Route::get('/health', fn () => response()->json([
                'status' => 'ok',
                'frame_version' => app(Frame::class)->version(),
            ]));

            Route::get('/shards', fn () => response()->json(app(ShardManager::class)->manifests()));

            Route::get('/frame', fn () => response()->json([
                'version' => app(Frame::class)->version(),
                'shards' => array_keys(app(Frame::class)->shards()),
            ]));

            Route::get('/events', function (\Illuminate\Http\Request $request) {
                $type = $request->string('type')->toString() ?: null;
                $source = $request->string('source')->toString() ?: null;
                $limit = (int) $request->input('limit', 100);

                return response()->json(app(EventBusContract::class)->history($type, $source, $limit));
            });

            // Auth
            Route::post('/auth/login', [\App\Frame\Http\Controllers\AuthController::class, 'login'])
                ->middleware('throttle:login');
            Route::middleware(['auth:sanctum'])->group(function () {
                Route::post('/auth/logout', [\App\Frame\Http\Controllers\AuthController::class, 'logout']);
                Route::get('/auth/me', [\App\Frame\Http\Controllers\AuthController::class, 'me']);
            });

            // Workers
            Route::get('/workers', fn () => response()->json([
                'pools' => app(\App\Frame\Services\WorkerService::class)->getPoolInfo(),
                'configured' => (array) config('shattered.worker_pools', []),
            ]));
        });

        // OpenAPI spec for the entire surface
        Route::get('/openapi.json', fn () => response()->json(app(\App\Frame\Services\OpenApiBuilder::class)->build()));
        Route::get('/docs', fn () => view('docs'));

        Route::get('/healthz', fn () => response('ok', 200));
        Route::get('/readyz', function () {
            try {
                \DB::connection()->getPdo();
                \Illuminate\Support\Facades\Redis::connection()->ping();

                return response('ready', 200);
            } catch (\Throwable $e) {
                return response('not ready: '.$e->getMessage(), 503);
            }
        });
    }
}
