<?php

declare(strict_types=1);

namespace App\Modules\Ocr\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\OcrProvider;
use App\Modules\Documents\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

final class OcrController extends Controller
{
    public function __construct(
        private readonly OcrProvider $ocr,
        private readonly EventBus $events,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json([
            'count' => Document::query()->where('status', 'ocr_pending')->count(),
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'enabled' => (bool) config('shattered.ocr.enabled', true),
            'provider' => (string) config('shattered.ocr.provider', 'textract'),
            'fallback' => (string) config('shattered.ocr.fallback', 'google_vision'),
        ]);
    }

    public function extract(Request $request, string $documentId): JsonResponse
    {
        if (! (bool) config('shattered.ocr.enabled', true)) {
            return response()->json(['error' => 'ocr is disabled'], 503);
        }
        $doc = Document::query()->findOrFail($documentId);
        if (! $doc->storage_path || ! Storage::exists($doc->storage_path)) {
            return response()->json(['error' => 'document file not found'], 404);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'ocr-');
        file_put_contents($tmp, Storage::get($doc->storage_path));
        try {
            $result = $this->ocr->extract($tmp, ['language' => $request->input('language')]);
        } catch (\Throwable $e) {
            @unlink($tmp);
            $this->events->emit('ocr.failed', ['document_id' => $documentId, 'error' => $e->getMessage()], 'ocr-shard');

            return response()->json(['error' => $e->getMessage()], 502);
        }
        @unlink($tmp);

        $doc->extracted_text = $result['text'];
        $doc->language = $result['language'] ?? $doc->language;
        $doc->status = 'ocr_done';
        $doc->save();

        $this->events->emit('ocr.completed', [
            'document_id' => $documentId,
            'characters' => mb_strlen($result['text']),
            'confidence' => $result['confidence'],
        ], 'ocr-shard');

        return response()->json([
            'document_id' => $documentId,
            'characters' => mb_strlen($result['text']),
            'confidence' => $result['confidence'],
            'language' => $result['language'],
        ]);
    }
}
