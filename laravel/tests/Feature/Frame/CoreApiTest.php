<?php

declare(strict_types=1);

it('returns ok from /api/health', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJsonStructure(['status', 'frame_version']);
});

it('returns shard manifests from /api/shards', function () {
    $resp = $this->getJson('/api/shards');
    $resp->assertOk();
    $data = $resp->json();
    expect($data)->toBeArray()->not->toBeEmpty();
    expect(array_column($data, 'name'))->toContain('dashboard', 'ach', 'documents');
});

it('returns frame state from /api/frame', function () {
    $this->getJson('/api/frame')
        ->assertOk()
        ->assertJsonStructure(['version', 'shards']);
});

it('returns ok from /healthz', function () {
    $this->get('/healthz')->assertOk();
});
