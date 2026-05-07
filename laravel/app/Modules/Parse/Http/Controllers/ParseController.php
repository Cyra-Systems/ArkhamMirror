<?php

declare(strict_types=1);

namespace App\Modules\Parse\Http\Controllers;

use App\Modules\Parse\Models\Chunk;
use App\Modules\Parse\Services\ParseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ParseController extends Controller
{
    public function __construct(
        private readonly ParseService $service,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => Chunk::query()->count()]);
    }

    public function chunks(string $documentId): JsonResponse
    {
        return response()->json(
            Chunk::query()->where('document_id', $documentId)->orderBy('chunk_index')->get()
        );
    }

    public function parse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'document_id' => 'required|uuid',
            'text' => 'required|string',
        ]);
        $chunks = $this->service->chunkDocument($data['document_id'], $data['text']);

        return response()->json(['count' => count($chunks), 'document_id' => $data['document_id']]);
    }
}
