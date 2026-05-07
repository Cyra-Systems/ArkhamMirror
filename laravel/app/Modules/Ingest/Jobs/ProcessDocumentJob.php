<?php

declare(strict_types=1);

namespace App\Modules\Ingest\Jobs;

use App\Frame\Contracts\EventBus;
use App\Modules\Documents\Models\Document;
use App\Modules\Embed\Services\EmbedService;
use App\Modules\Parse\Services\ParseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pipeline job: parse → embed for an uploaded document.
 *
 * Runs on the cpu-parse queue. The chunks land in the parse shard;
 * embedded vectors land in the arkham_chunks pgvector collection.
 */
final class ProcessDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public readonly string $documentId,
    ) {
        $this->onQueue('cpu-parse');
    }

    public function handle(
        ParseService $parser,
        EmbedService $embedder,
        EventBus $events,
    ): void {
        $document = Document::query()->find($this->documentId);
        if (! $document) {
            return;
        }
        $text = (string) ($document->extracted_text ?? '');
        if ($text === '') {
            $events->emit('ingest.skipped', [
                'document_id' => $this->documentId,
                'reason' => 'no_extracted_text',
            ], 'ingest-shard');

            return;
        }

        $chunks = $parser->chunkDocument($this->documentId, $text);

        $items = [];
        foreach ($chunks as $chunk) {
            $items[] = [
                'id' => (string) $chunk->id,
                'text' => (string) $chunk->text,
                'payload' => [
                    'document_id' => $this->documentId,
                    'chunk_index' => (int) $chunk->chunk_index,
                ],
            ];
        }
        if ($items) {
            try {
                $embedder->embedAndStore('arkham_chunks', $items);
            } catch (\Throwable $e) {
                $events->emit('embed.failed', [
                    'document_id' => $this->documentId,
                    'error' => $e->getMessage(),
                ], 'ingest-shard');
                throw $e;
            }
        }

        $document->status = 'processed';
        $document->processed_at = now();
        $document->page_count = count($chunks);
        $document->save();

        $events->emit('documents.processed', [
            'document_id' => $this->documentId,
            'chunks' => count($chunks),
        ], 'ingest-shard');
    }
}
