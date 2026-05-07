<?php

declare(strict_types=1);

namespace App\Modules\Ingest\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Documents\Models\Document;
use App\Modules\Documents\Services\DocumentService;
use App\Modules\Ingest\Jobs\ProcessDocumentJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class IngestController extends Controller
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly EventBus $events,
    ) {}

    public function count(): JsonResponse
    {
        $count = Document::query()->where('status', 'uploaded')->count();

        return response()->json(['count' => $count]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:65536',
            'project_id' => 'nullable|uuid',
            'extracted_text' => 'nullable|string',
        ]);
        $doc = $this->documents->ingest(
            $request->file('file'),
            $request->input('project_id'),
            (string) ($request->user()?->getAuthIdentifier() ?? 'anonymous'),
        );
        if ($extracted = (string) $request->input('extracted_text', '')) {
            $doc->extracted_text = $extracted;
            $doc->save();
        }
        ProcessDocumentJob::dispatch((string) $doc->id);

        return response()->json(['document_id' => $doc->id, 'status' => $doc->status], 202);
    }

    public function process(string $documentId): JsonResponse
    {
        $doc = Document::query()->findOrFail($documentId);
        ProcessDocumentJob::dispatch((string) $doc->id);
        $this->events->emit('ingest.queued', ['document_id' => $documentId], 'ingest-shard');

        return response()->json(['document_id' => $documentId, 'queued' => true], 202);
    }
}
