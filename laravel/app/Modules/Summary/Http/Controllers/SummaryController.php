<?php

declare(strict_types=1);

namespace App\Modules\Summary\Http\Controllers;

use App\Modules\Summary\Models\Summary;
use App\Modules\Summary\Services\SummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class SummaryController extends Controller
{
    public function __construct(
        private readonly SummaryService $service,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => Summary::query()->count()]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = Summary::query();
        foreach (['subject_type', 'subject_id', 'project_id'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }

        return response()->json($q->orderByDesc('updated_at')->limit(200)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Summary::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => 'required|string|max:32',
            'subject_id' => 'required|string|max:36',
            'text' => 'required|string',
            'project_id' => 'nullable|uuid',
        ]);
        try {
            $s = $this->service->summarize(
                $data['subject_type'],
                $data['subject_id'],
                $data['text'],
                $data['project_id'] ?? null,
            );

            return response()->json($s, 201);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
