<?php

declare(strict_types=1);

namespace App\Modules\Embed\Http\Controllers;

use App\Frame\Contracts\VectorStore;
use App\Modules\Embed\Services\EmbedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class EmbedController extends Controller
{
    public function __construct(
        private readonly EmbedService $service,
        private readonly VectorStore $store,
    ) {}

    public function count(): JsonResponse
    {
        try {
            $info = \DB::table('arkham_vectors.collections')->orderBy('name')->get();
        } catch (\Throwable) {
            $info = collect();
        }

        return response()->json(['count' => (int) $info->sum('vector_count'), 'collections' => $info]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection' => 'required|string|max:100',
            'items' => 'required|array|min:1|max:1000',
            'items.*.id' => 'required|string|max:36',
            'items.*.text' => 'required|string',
            'items.*.payload' => 'nullable|array',
        ]);
        $count = $this->service->embedAndStore($data['collection'], $data['items']);

        return response()->json(['count' => $count, 'collection' => $data['collection']]);
    }

    public function searchByText(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection' => 'required|string|max:100',
            'q' => 'required|string',
            'k' => 'nullable|integer|min:1|max:100',
            'filters' => 'nullable|array',
        ]);
        $hits = $this->service->searchByText(
            $data['collection'],
            $data['q'],
            (int) ($data['k'] ?? 10),
            (array) ($data['filters'] ?? []),
        );

        return response()->json(['hits' => $hits]);
    }

    public function searchByVector(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection' => 'required|string|max:100',
            'vector' => 'required|array|min:1',
            'k' => 'nullable|integer|min:1|max:100',
            'filters' => 'nullable|array',
        ]);
        $hits = $this->service->search(
            $data['collection'],
            array_map('floatval', $data['vector']),
            (int) ($data['k'] ?? 10),
            (array) ($data['filters'] ?? []),
        );

        return response()->json(['hits' => $hits]);
    }
}
