<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $service,
    ) {}

    public function health(): JsonResponse
    {
        return response()->json($this->service->health());
    }

    public function database(): JsonResponse
    {
        return response()->json($this->service->databaseStats());
    }

    public function workers(): JsonResponse
    {
        return response()->json($this->service->workerPools());
    }

    public function events(Request $request): JsonResponse
    {
        $limit = max(1, min(1000, (int) $request->input('limit', 100)));

        return response()->json(['events' => $this->service->recentEvents($limit)]);
    }

    public function llm(): JsonResponse
    {
        return response()->json($this->service->llmStatus());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => count(app(\App\Frame\Frame::class)->shards())]);
    }
}
