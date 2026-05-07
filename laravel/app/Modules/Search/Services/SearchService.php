<?php

declare(strict_types=1);

namespace App\Modules\Search\Services;

use App\Frame\Contracts\EmbeddingProvider;
use App\Frame\Contracts\LlmProvider;
use App\Frame\Contracts\VectorStore;
use App\Modules\Documents\Models\Document;
use App\Modules\Parse\Models\Chunk;
use Illuminate\Support\Facades\DB;

/**
 * Hybrid search:
 *  - semantic: pgvector kNN over arkham_chunks
 *  - regex/full-text: Postgres pg_trgm + ILIKE on Document.extracted_text
 *  - rag: semantic retrieve + LLM answer compose
 */
final class SearchService
{
    public function __construct(
        private readonly VectorStore $vectors,
        private readonly EmbeddingProvider $embeddings,
        private readonly LlmProvider $llm,
    ) {}

    /**
     * @param  array<string,mixed>  $filters
     * @return list<array{chunk_id:string, document_id:?string, score:float, text:string}>
     */
    public function semantic(string $query, int $k = 10, array $filters = []): array
    {
        $vec = $this->embeddings->embed([$query])[0] ?? [];
        if (! $vec) {
            return [];
        }
        $hits = $this->vectors->search('arkham_chunks', $vec, $k, $filters);
        $out = [];
        foreach ($hits as $h) {
            $payload = $h['payload'];
            $out[] = [
                'chunk_id' => (string) $h['id'],
                'document_id' => isset($payload['document_id']) ? (string) $payload['document_id'] : null,
                'score' => (float) $h['score'],
                'text' => (string) ($payload['text'] ?? ''),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{document_id:string, title:string, snippet:string, rank:float}>
     */
    public function fullText(string $query, int $k = 10): array
    {
        $driver = DB::connection()->getDriverName();
        if ($driver !== 'pgsql') {
            return Document::query()
                ->where('extracted_text', 'like', '%'.$query.'%')
                ->limit($k)
                ->get()
                ->map(fn (Document $d) => [
                    'document_id' => (string) $d->id,
                    'title' => (string) $d->title,
                    'snippet' => mb_substr((string) $d->extracted_text, 0, 240),
                    'rank' => 1.0,
                ])->all();
        }

        $rows = DB::select(
            'SELECT id, title, similarity(extracted_text, ?) AS rank, '.
            'LEFT(extracted_text, 240) AS snippet '.
            'FROM arkham_documents.documents '.
            "WHERE extracted_text % ? OR extracted_text ILIKE '%' || ? || '%' ".
            'ORDER BY rank DESC NULLS LAST LIMIT ?',
            [$query, $query, $query, $k],
        );

        return array_map(static fn ($r) => [
            'document_id' => (string) $r->id,
            'title' => (string) $r->title,
            'snippet' => (string) $r->snippet,
            'rank' => (float) ($r->rank ?? 0),
        ], $rows);
    }

    /**
     * RAG answer using semantic retrieval + LLM.
     *
     * @return array{answer:string, sources:list<array<string,mixed>>, model:string}
     */
    public function rag(string $question, int $k = 5): array
    {
        $hits = $this->semantic($question, $k);
        $context = '';
        foreach ($hits as $i => $h) {
            $context .= '['.($i + 1)."] ".$h['text']."\n\n";
        }
        $messages = [
            ['role' => 'system', 'content' => 'You answer questions strictly from the provided context. Cite numbered sources like [1].'],
            ['role' => 'user', 'content' => "Context:\n{$context}\nQuestion: {$question}"],
        ];
        $resp = $this->llm->chat($messages, ['temperature' => 0.0]);

        $sources = [];
        foreach ($hits as $i => $h) {
            $sources[] = [
                'index' => $i + 1,
                'chunk_id' => $h['chunk_id'],
                'document_id' => $h['document_id'],
                'score' => $h['score'],
                'snippet' => mb_substr($h['text'], 0, 300),
            ];
        }

        return [
            'answer' => $resp->content,
            'sources' => $sources,
            'model' => $resp->model,
        ];
    }

    /**
     * @return list<array{document_id:string, title:string, chunks:list<array<string,mixed>>}>
     */
    public function searchInChunks(string $query, int $k = 20): array
    {
        // Hybrid: take semantic hits and group by document
        $hits = $this->semantic($query, $k);
        $byDoc = [];
        foreach ($hits as $h) {
            $docId = (string) ($h['document_id'] ?? '');
            if ($docId === '') {
                continue;
            }
            $byDoc[$docId][] = $h;
        }
        if (! $byDoc) {
            return [];
        }
        $docs = Document::query()->whereIn('id', array_keys($byDoc))->get()->keyBy('id');
        $out = [];
        foreach ($byDoc as $docId => $chunks) {
            $doc = $docs->get($docId);
            if (! $doc) {
                continue;
            }
            $out[] = [
                'document_id' => $docId,
                'title' => (string) $doc->title,
                'chunks' => $chunks,
            ];
        }
        usort($out, static fn ($a, $b) => ($b['chunks'][0]['score'] ?? 0) <=> ($a['chunks'][0]['score'] ?? 0));

        return $out;
    }
}
