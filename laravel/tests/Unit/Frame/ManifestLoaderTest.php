<?php

declare(strict_types=1);

use App\Frame\ManifestLoader;
use App\Frame\Manifest\NavigationConfig;
use App\Frame\Manifest\ShardManifest;

beforeEach(function () {
    $this->loader = new ManifestLoader;
});

it('parses a v5 manifest from an array', function () {
    /** @var ManifestLoader $loader */
    $loader = $this->loader;

    $manifest = $loader->fromArray([
        'name' => 'demo',
        'version' => '1.2.3',
        'description' => 'A demo shard',
        'api_prefix' => '/api/demo',
        'navigation' => [
            'category' => 'System',
            'order' => 5,
            'icon' => 'Box',
            'label' => 'Demo',
            'route' => '/demo',
            'sub_routes' => [
                ['id' => 'a', 'label' => 'A', 'route' => '/demo/a', 'icon' => 'A'],
            ],
        ],
        'dependencies' => ['services' => ['database'], 'optional' => [], 'shards' => []],
        'capabilities' => ['feature_one'],
        'events' => ['publishes' => ['demo.created'], 'subscribes' => ['document.processed']],
        'state' => ['strategy' => 'url', 'url_params' => ['filter']],
        'ui' => ['has_custom_ui' => true, 'id_field' => 'id', 'selectable' => true],
    ]);

    expect($manifest)->toBeInstanceOf(ShardManifest::class);
    expect($manifest->name())->toBe('demo');
    expect($manifest->version())->toBe('1.2.3');
    expect($manifest->apiPrefix())->toBe('/api/demo');
    expect($manifest->navigation)->toBeInstanceOf(NavigationConfig::class);
    expect($manifest->navigation->category)->toBe('System');
    expect($manifest->navigation->order)->toBe(5);
    expect($manifest->navigation->subRoutes)->toHaveCount(1);
    expect($manifest->capabilities)->toBe(['feature_one']);
    expect($manifest->events->publishes)->toBe(['demo.created']);
    expect($manifest->state->strategy)->toBe('url');
    expect($manifest->ui->hasCustomUi)->toBeTrue();
});

it('rejects an empty name', function () {
    /** @var ManifestLoader $loader */
    $loader = $this->loader;
    $loader->fromArray([]);
})->throws(InvalidArgumentException::class, 'Manifest missing required field');

it('rejects an unknown navigation category', function () {
    /** @var ManifestLoader $loader */
    $loader = $this->loader;
    $loader->fromArray([
        'name' => 'demo',
        'navigation' => ['category' => 'Bogus', 'order' => 1, 'icon' => 'X', 'label' => 'X', 'route' => '/x'],
    ]);
})->throws(InvalidArgumentException::class, 'Invalid navigation category');

it('round-trips toArray()', function () {
    /** @var ManifestLoader $loader */
    $loader = $this->loader;

    $raw = [
        'name' => 'demo',
        'version' => '0.1.0',
        'description' => '',
        'entry_point' => '',
        'api_prefix' => '/api/demo',
        'requires_frame' => '>=0.1.0',
        'navigation' => [
            'category' => 'System',
            'order' => 5,
            'icon' => 'Box',
            'label' => 'Demo',
            'route' => '/demo',
            'badge_endpoint' => null,
            'badge_type' => null,
            'sub_routes' => [],
        ],
    ];
    $manifest = $loader->fromArray($raw);
    $arr = $manifest->toArray();
    expect($arr['name'])->toBe('demo');
    expect($arr['navigation']['category'])->toBe('System');
});
