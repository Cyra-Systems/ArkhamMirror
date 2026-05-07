<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Controllers;

use App\Modules\Search\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $search,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => 0]);
    }

    public function semantic(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'required|string',
            'k' => 'nullable|integer|min:1|max:100',
        ]);

        return response()->json(['hits' => $this->search->semantic($data['q'], (int) ($data['k'] ?? 10))]);
    }

    public function fullText(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'required|string',
            'k' => 'nullable|integer|min:1|max:100',
        ]);

        return response()->json(['hits' => $this->search->fullText($data['q'], (int) ($data['k'] ?? 10))]);
    }

    public function chunks(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'required|string',
            'k' => 'nullable|integer|min:1|max:100',
        ]);

        return response()->json(['results' => $this->search->searchInChunks($data['q'], (int) ($data['k'] ?? 20))]);
    }

    public function rag(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => 'required|string',
            'k' => 'nullable|integer|min:1|max:20',
        ]);
        try {
            return response()->json($this->search->rag($data['q'], (int) ($data['k'] ?? 5)));
        } catch (\Throwable $e) {
            return response()->json([
                'answer' => '',
                'sources' => [],
                'error' => $e->getMessage(),
            ], 502);
        }
    }
}
