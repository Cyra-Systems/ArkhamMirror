<?php

declare(strict_types=1);

namespace App\Modules\Timeline\Http\Controllers;

use App\Modules\Timeline\Models\TimelineEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class TimelineController extends Controller
{
    public function count(): JsonResponse
    {
        return response()->json(['count' => TimelineEvent::query()->count()]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = TimelineEvent::query();
        if ($projectId = $request->string('project_id')->toString()) {
            $q->where('project_id', $projectId);
        }
        if ($category = $request->string('category')->toString()) {
            $q->where('category', $category);
        }
        if ($from = $request->string('from')->toString()) {
            $q->where('occurred_at', '>=', $from);
        }
        if ($to = $request->string('to')->toString()) {
            $q->where('occurred_at', '<=', $to);
        }

        return response()->json($q->orderBy('occurred_at')->limit(2000)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(TimelineEvent::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'occurred_at' => 'required|date',
            'ended_at' => 'nullable|date',
            'category' => 'nullable|string|max:64',
            'entity_ids' => 'nullable|array',
            'document_ids' => 'nullable|array',
            'attributes' => 'nullable|array',
            'confidence' => 'nullable|numeric|min:0|max:1',
            'project_id' => 'nullable|uuid',
        ]);

        return response()->json(TimelineEvent::create($data), 201);
    }
}
