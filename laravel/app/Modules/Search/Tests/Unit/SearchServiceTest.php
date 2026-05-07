<?php

declare(strict_types=1);

namespace App\Modules\Search\Tests\Unit;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\LlmProvider;
use App\Frame\Contracts\VectorStore;
use App\Frame\Services\LlmResponse;
use App\Modules\Search\Services\SearchService;
use Mockery;
use PHPUnit\Framework\TestCase;

final class SearchServiceTest extends TestCase
{
    public function test_semantic_returns_empty_on_empty_query_vector(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('embed')->andReturn([[]]);
        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('search')->never();
        $llm = Mockery::mock(LlmProvider::class);
        $svc = new SearchService($store, $emb, $llm);
        $this->assertSame([], $svc->semantic('hello'));
    }

    public function test_semantic_maps_payload_into_chunks(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('embed')->andReturn([[0.1, 0.2]]);
        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('search')->once()->andReturn([
            ['id' => 'c1', 'score' => 0.9, 'payload' => ['document_id' => 'd1', 'text' => 'hello world']],
        ]);
        $llm = Mockery::mock(LlmProvider::class);

        $svc = new SearchService($store, $emb, $llm);
        $hits = $svc->semantic('hello');
        $this->assertCount(1, $hits);
        $this->assertSame('c1', $hits[0]['chunk_id']);
        $this->assertSame('d1', $hits[0]['document_id']);
        $this->assertSame('hello world', $hits[0]['text']);
        $this->assertGreaterThan(0, $hits[0]['score']);
    }

    public function test_rag_composes_answer_with_sources(): void
    {
        $emb = Mockery::mock(EmbeddingProvider::class);
        $emb->shouldReceive('embed')->andReturn([[0.1]]);
        $store = Mockery::mock(VectorStore::class);
        $store->shouldReceive('search')->andReturn([
            ['id' => 'c1', 'score' => 0.9, 'payload' => ['document_id' => 'd1', 'text' => 'context bit']],
        ]);
        $llm = Mockery::mock(LlmProvider::class);
        $llm->shouldReceive('chat')->once()->andReturn(new LlmResponse(content: 'The answer is 42 [1].', model: 'gpt-x'));

        $svc = new SearchService($store, $emb, $llm);
        $resp = $svc->rag('What is the answer?', 1);
        $this->assertSame('The answer is 42 [1].', $resp['answer']);
        $this->assertCount(1, $resp['sources']);
        $this->assertSame('c1', $resp['sources'][0]['chunk_id']);
        $this->assertSame('gpt-x', $resp['model']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
