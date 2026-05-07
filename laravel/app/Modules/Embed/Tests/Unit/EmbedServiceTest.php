<?php

declare(strict_types=1);

namespace App\Modules\Embed\Tests\Unit;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\VectorStore;
use App\Modules\Embed\Services\EmbedService;
use Mockery;
use PHPUnit\Framework\TestCase;

final class EmbedServiceTest extends TestCase
{
    public function test_embed_and_store_creates_collection_when_missing(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('dimensions')->andReturn(1536);
        $emb->shouldReceive('embed')->once()->with(['hello', 'world'])->andReturn([
            array_fill(0, 1536, 0.1),
            array_fill(0, 1536, 0.2),
        ]);

        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('hasCollection')->once()->with('demo')->andReturn(false);
        $store->shouldReceive('createCollection')->once()->with('demo', 1536, 'cosine');
        $store->shouldReceive('upsert')->once()->andReturn(2);

        $events = Mockery::mock(EventBus::class);
        $events->shouldReceive('emit')->once()->with('embed.completed', Mockery::on(function ($payload) {
            return $payload['collection'] === 'demo' && $payload['count'] === 2;
        }), 'embed-shard');

        $svc = new EmbedService($emb, $store, $events);
        $count = $svc->embedAndStore('demo', [
            ['id' => 'a', 'text' => 'hello'],
            ['id' => 'b', 'text' => 'world'],
        ]);
        $this->assertSame(2, $count);
    }

    public function test_embed_and_store_skips_creation_when_collection_exists(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('dimensions')->andReturn(1536);
        $emb->shouldReceive('embed')->once()->andReturn([array_fill(0, 1536, 0.5)]);

        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('hasCollection')->once()->andReturn(true);
        $store->shouldReceive('createCollection')->never();
        $store->shouldReceive('upsert')->once()->andReturn(1);

        $events = Mockery::mock(EventBus::class);
        $events->shouldReceive('emit')->once();

        $svc = new EmbedService($emb, $store, $events);
        $this->assertSame(1, $svc->embedAndStore('demo', [['id' => 'a', 'text' => 'hi']]));
    }

    public function test_search_by_text_embeds_query_and_delegates(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('dimensions')->andReturn(1536);
        $emb->shouldReceive('embed')->once()->with(['question'])->andReturn([[0.1, 0.2, 0.3]]);

        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('search')->once()->with('demo', [0.1, 0.2, 0.3], 5, [])->andReturn([
            ['id' => 'x', 'score' => 0.9, 'payload' => []],
        ]);

        $events = Mockery::mock(EventBus::class);

        $svc = new EmbedService($emb, $store, $events);
        $hits = $svc->searchByText('demo', 'question', 5);
        $this->assertCount(1, $hits);
        $this->assertSame('x', $hits[0]['id']);
    }

    public function test_search_by_text_returns_empty_on_empty_embedding(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('dimensions')->andReturn(1536);
        $emb->shouldReceive('embed')->andReturn([[]]);
        $store = Mockery::mock(VectorStore::class);
        $events = Mockery::mock(EventBus::class);

        $svc = new EmbedService($emb, $store, $events);
        $this->assertSame([], $svc->searchByText('demo', 'q', 5));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
