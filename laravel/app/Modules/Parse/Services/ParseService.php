<?php

declare(strict_types=1);

namespace App\Modules\Parse\Services;

use App\Frame\Contracts\EventBus;
use App\Modules\Parse\Models\Chunk;

final class ParseService
{
    public function __construct(
        private readonly TextChunker $chunker,
        private readonly EventBus $events,
    ) {}

    /**
     * @return list<Chunk>
     */
    public function chunkDocument(string $documentId, string $text): array
    {
        // Replace existing chunks for the document
        Chunk::query()->where('document_id', $documentId)->delete();

        $chunks = [];
        foreach ($this->chunker->chunk($text) as $row) {
            $chunks[] = Chunk::create([
                'document_id' => $documentId,
                'chunk_index' => (int) $row['index'],
                'text' => (string) $row['text'],
                'start_offset' => (int) $row['start'],
                'end_offset' => (int) $row['end'],
                'token_count' => (int) ceil(mb_strlen($row['text']) / 4),
            ]);
        }
        $this->events->emit('parse.completed', [
            'document_id' => $documentId,
            'chunks' => count($chunks),
        ], 'parse-shard');

        return $chunks;
    }
}
