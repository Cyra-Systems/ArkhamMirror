<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Frame Version
    |--------------------------------------------------------------------------
    | Reported to shards on initialization; used by manifest compatibility checks.
    */
    'frame_version' => env('SHATTERED_FRAME_VERSION', '0.1.0'),

    /*
    |--------------------------------------------------------------------------
    | Tenant Mode
    |--------------------------------------------------------------------------
    | "single"   — one tenant per deployment (default; simpler operation)
    | "multi"    — multiple tenants behind sub-domains or path prefixes
    */
    'tenant_mode' => env('SHATTERED_TENANT_MODE', 'single'),

    /*
    |--------------------------------------------------------------------------
    | Shards
    |--------------------------------------------------------------------------
    | Each entry maps a shard name to its ServiceProvider + manifest path.
    | Set "enabled" => false to load the manifest but skip route registration.
    | Mirrors config/shattered.yaml from the Python implementation.
    */
    'shards' => [

        // System
        'dashboard'        => ['provider' => \App\Modules\Dashboard\DashboardServiceProvider::class,                'enabled' => true],
        'settings'         => ['provider' => \App\Modules\Settings\SettingsServiceProvider::class,                  'enabled' => true],
        'projects'         => ['provider' => \App\Modules\Projects\ProjectsServiceProvider::class,                  'enabled' => true],

        // Data pipeline
        'documents'        => ['provider' => \App\Modules\Documents\DocumentsServiceProvider::class,                'enabled' => true],
        'ingest'           => ['provider' => \App\Modules\Ingest\IngestServiceProvider::class,                      'enabled' => true],
        'parse'            => ['provider' => \App\Modules\Parse\ParseServiceProvider::class,                        'enabled' => true],
        'embed'            => ['provider' => \App\Modules\Embed\EmbedServiceProvider::class,                        'enabled' => true],
        'ocr'              => ['provider' => \App\Modules\Ocr\OcrServiceProvider::class,                            'enabled' => true],

        // Search & Analysis
        'search'           => ['provider' => \App\Modules\Search\SearchServiceProvider::class,                      'enabled' => true],
        'entities'         => ['provider' => \App\Modules\Entities\EntitiesServiceProvider::class,                  'enabled' => true],
        'claims'           => ['provider' => \App\Modules\Claims\ClaimsServiceProvider::class,                      'enabled' => true],
        'credibility'      => ['provider' => \App\Modules\Credibility\CredibilityServiceProvider::class,            'enabled' => true],
        'provenance'       => ['provider' => \App\Modules\Provenance\ProvenanceServiceProvider::class,              'enabled' => true],
        'ach'              => ['provider' => \App\Modules\Ach\AchServiceProvider::class,                            'enabled' => true],
        'contradictions'   => ['provider' => \App\Modules\Contradictions\ContradictionsServiceProvider::class,      'enabled' => true],
        'anomalies'        => ['provider' => \App\Modules\Anomalies\AnomaliesServiceProvider::class,                'enabled' => true],
        'patterns'         => ['provider' => \App\Modules\Patterns\PatternsServiceProvider::class,                  'enabled' => true],
        'summary'          => ['provider' => \App\Modules\Summary\SummaryServiceProvider::class,                    'enabled' => true],

        // Visualization
        'graph'            => ['provider' => \App\Modules\Graph\GraphServiceProvider::class,                        'enabled' => true],
        'timeline'         => ['provider' => \App\Modules\Timeline\TimelineServiceProvider::class,                  'enabled' => true],

        // Specialized
        'media-forensics'  => ['provider' => \App\Modules\MediaForensics\MediaForensicsServiceProvider::class,      'enabled' => true],

        // Export
        'templates'        => ['provider' => \App\Modules\Templates\TemplatesServiceProvider::class,                'enabled' => true],
        'export'           => ['provider' => \App\Modules\Export\ExportServiceProvider::class,                      'enabled' => true],
        'reports'          => ['provider' => \App\Modules\Reports\ReportsServiceProvider::class,                    'enabled' => true],
        'letters'          => ['provider' => \App\Modules\Letters\LettersServiceProvider::class,                    'enabled' => true],
        'packets'          => ['provider' => \App\Modules\Packets\PacketsServiceProvider::class,                    'enabled' => true],
    ],

    /*
    |--------------------------------------------------------------------------
    | Embeddings
    |--------------------------------------------------------------------------
    */
    'embeddings' => [
        'provider'   => env('EMBEDDING_PROVIDER', 'openai'),
        'model'      => env('EMBEDDING_MODEL', 'text-embedding-3-small'),
        'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),
        'batch_size' => (int) env('EMBEDDING_BATCH_SIZE', 64),
        'cache_ttl'  => 60 * 60 * 24 * 30, // 30 days
    ],

    /*
    |--------------------------------------------------------------------------
    | LLM
    |--------------------------------------------------------------------------
    */
    'llm' => [
        'provider'   => env('LLM_PROVIDER', 'openai'),
        'model'      => env('LLM_MODEL', 'gpt-4o-mini'),
        'timeout'    => (int) env('LLM_TIMEOUT', 120),
        'max_tokens' => (int) env('LLM_MAX_TOKENS', 4096),
    ],

    /*
    |--------------------------------------------------------------------------
    | OCR
    |--------------------------------------------------------------------------
    */
    'ocr' => [
        'enabled'  => (bool) env('OCR_ENABLED', true),
        'provider' => env('OCR_PROVIDER', 'textract'),
        'fallback' => env('OCR_FALLBACK', 'google_vision'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Worker Pools
    |--------------------------------------------------------------------------
    | Pool name => default concurrency. Each pool maps to a Laravel queue name.
    | Workers are scaled by docker-compose `--scale queue-{pool}=N`.
    */
    'worker_pools' => [
        'default'    => 2,
        'cpu-parse'  => 2,
        'cpu-embed'  => 2,
        'llm'        => 4,
        'export'     => 2,
        'ocr'        => 2,
        'ingest'     => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Event History
    |--------------------------------------------------------------------------
    */
    'events' => [
        'history_size'    => 1000,
        'retention_days'  => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Vector Collections (defaults)
    |--------------------------------------------------------------------------
    | Standardized on 1536-D for OpenAI text-embedding-3-small.
    */
    'vectors' => [
        'default_dimensions' => 1536,
        'default_metric'     => 'cosine',
        'collections'        => [
            'arkham_chunks'     => ['dimensions' => 1536, 'metric' => 'cosine', 'lists' => 1000, 'probes' => 32],
            'arkham_documents'  => ['dimensions' => 1536, 'metric' => 'cosine', 'lists' => 316,  'probes' => 18],
            'arkham_entities'   => ['dimensions' => 1536, 'metric' => 'cosine', 'lists' => 707,  'probes' => 27],
        ],
    ],
];
