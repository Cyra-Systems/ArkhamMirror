<?php

declare(strict_types=1);

namespace App\Modules\Projects\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ProjectController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Project::query();
        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }

        return response()->json($q->orderByDesc('updated_at')->limit(200)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Project::query()->where('status', '!=', 'archived')->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Project::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,completed,archived',
            'owner' => 'nullable|string',
            'metadata' => 'nullable|array',
            'tags' => 'nullable|array',
        ]);
        $project = Project::create($data);
        $this->events->emit('projects.created', ['project_id' => $project->id], 'projects-shard');

        return response()->json($project, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $p = Project::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,completed,archived',
            'owner' => 'nullable|string',
            'metadata' => 'nullable|array',
            'tags' => 'nullable|array',
        ]);
        $p->fill($data);
        if (($data['status'] ?? null) === 'archived' && ! $p->archived_at) {
            $p->archived_at = now();
        }
        $p->save();
        $this->events->emit('projects.updated', ['project_id' => $p->id], 'projects-shard');

        return response()->json($p);
    }

    public function destroy(string $id): JsonResponse
    {
        $deleted = (bool) Project::query()->where('id', $id)->delete();
        if ($deleted) {
            $this->events->emit('projects.deleted', ['project_id' => $id], 'projects-shard');
        }

        return response()->json(['deleted' => $deleted], $deleted ? 200 : 404);
    }
}
