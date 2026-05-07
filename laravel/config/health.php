<?php

declare(strict_types=1);

return [
    /*
    | Spatie/laravel-health configuration.
    | Checks listed below are registered in App\Providers\HealthServiceProvider
    | and surfaced via the /health-check route.
    */

    'oh_dear_endpoint' => [
        'enabled' => false,
        'secret' => env('OH_DEAR_HEALTH_CHECK_SECRET'),
        'url' => '/oh-dear-health-check-results',
    ],

    'result_stores' => [
        \Spatie\Health\ResultStores\EloquentHealthResultStore::class,
    ],

    'silenced' => [],

    'theme' => 'light',
];
