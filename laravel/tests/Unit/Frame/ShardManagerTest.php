<?php

declare(strict_types=1);

use App\Frame\Frame;
use App\Frame\ShardManager;

it('lists all enabled shard names', function () {
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);
    $names = $manager->enabledNames();
    expect($names)->toContain('dashboard', 'ach', 'documents', 'graph');
    expect($names)->toHaveCount(26);
});

it('returns sorted manifests', function () {
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);
    $manifests = $manager->manifests();
    expect($manifests)->not->toBeEmpty();
    foreach ($manifests as $m) {
        expect($m)->toHaveKey('name');
        expect($m)->toHaveKey('version');
    }
});

it('all enabled shards register with the Frame', function () {
    /** @var Frame $frame */
    $frame = app(Frame::class);
    /** @var ShardManager $manager */
    $manager = app(ShardManager::class);

    foreach ($manager->enabledNames() as $name) {
        expect($frame->shard($name))->not->toBeNull("Shard '{$name}' did not register with Frame");
    }
});
