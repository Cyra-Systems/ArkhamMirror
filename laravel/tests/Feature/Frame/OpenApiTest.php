<?php

declare(strict_types=1);

it('serves an OpenAPI 3 document at /openapi.json', function () {
    $resp = $this->getJson('/openapi.json');
    $resp->assertOk();
    $data = $resp->json();
    expect($data)->toHaveKeys(['openapi', 'info', 'paths', 'tags']);
    expect($data['openapi'])->toMatch('/^3\\./');

    // Every loaded shard appears as a tag.
    $tagNames = collect($data['tags'])->pluck('name')->all();
    expect($tagNames)->toContain('ach', 'dashboard', 'documents', 'graph', 'timeline', 'search');

    // Per-shard /api/{shard}/health is in paths.
    expect(array_keys($data['paths']))->toContain('/api/ach/health', '/api/documents/health');
});

it('exposes /api/workers', function () {
    $this->getJson('/api/workers')
        ->assertOk()
        ->assertJsonStructure(['pools', 'configured']);
});
