<?php

declare(strict_types=1);

namespace App\Modules\Entities\Jobs;

use App\Modules\Documents\Models\Document;
use App\Modules\Entities\Services\EntityExtractor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ExtractEntitiesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(
        public readonly string $documentId,
    ) {
        $this->onQueue('llm');
    }

    public function handle(EntityExtractor $extractor): void
    {
        $doc = Document::query()->find($this->documentId);
        if (! $doc || ! $doc->extracted_text) {
            return;
        }
        $extractor->extractFromText((string) $doc->extracted_text, $doc->project_id, $this->documentId);
    }
}
