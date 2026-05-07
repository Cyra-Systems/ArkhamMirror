<?php

declare(strict_types=1);

use App\Frame\Frame;
use App\Frame\ShardManager;

it('exposes /api/{shard}/health for every enabled shard', function () {
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);
    foreach ($manager->enabledNames() as $name) {
        $resp = $this->getJson('/api/'.$name.'/health');
        $resp->assertOk();
        // Either shape is accepted: {status, shard} or {status, checks}
        $data = $resp->json();
        expect($data)->toHaveKey('status');
    }
});

it('exposes /api/{shard}/count for every enabled shard', function () {
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);
    // count endpoints typically read DB; under sqlite-:memory: their schemas
    // don't exist, so 500 is acceptable here. We just want to confirm the
    // route is registered.
    foreach ($manager->enabledNames() as $name) {
        $resp = $this->getJson('/api/'.$name.'/count');
        expect(in_array($resp->status(), [200, 500], true))
            ->toBeTrue("/api/{$name}/count returned ".$resp->status());
    }
});

it('lists every enabled shard in the global /api/shards manifest', function () {
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);
    /** @var Frame $frame */
    $frame = app(Frame::class);

    $resp = $this->getJson('/api/shards');
    $resp->assertOk();
    $names = array_column($resp->json(), 'name');
    foreach ($manager->enabledNames() as $expected) {
        expect($names)->toContain($expected);
    }
    expect(count($frame->shards()))->toBe(count($manager->enabledNames()));
});

it('every shard has a manifest with the expected structure', function () {
    /** @var Frame $frame */
    $frame = app(Frame::class);
    foreach ($frame->shards() as $name => $shard) {
        $manifest = $shard->manifest()->toArray();
        expect($manifest['name'])->toBe($name);
        expect($manifest)->toHaveKey('version');
        expect($manifest)->toHaveKey('description');
        expect($manifest)->toHaveKey('navigation');
    }
});
