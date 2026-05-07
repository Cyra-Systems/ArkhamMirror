<?php

declare(strict_types=1);

namespace App\Modules\Templates\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Templates\Models\Template;
use App\Modules\Templates\Services\TemplateRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class TemplateController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
        private readonly TemplateRenderer $renderer,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(Template::query()->orderBy('name')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Template::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Template::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'format' => 'nullable|in:markdown,html,blade',
            'category' => 'nullable|string|max:64',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'metadata' => 'nullable|array',
            'is_system' => 'nullable|boolean',
            'owner' => 'nullable|string',
        ]);
        $t = Template::create($data);
        $this->events->emit('templates.created', ['template_id' => $t->id], 'templates-shard');

        return response()->json($t, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $t = Template::query()->findOrFail($id);
        $t->fill($request->only([
            'name', 'format', 'category', 'content', 'variables', 'metadata', 'owner',
        ]));
        $t->save();
        $this->events->emit('templates.updated', ['template_id' => $t->id], 'templates-shard');

        return response()->json($t);
    }

    public function destroy(string $id): JsonResponse
    {
        $deleted = (bool) Template::query()->where('id', $id)->delete();
        if ($deleted) {
            $this->events->emit('templates.deleted', ['template_id' => $id], 'templates-shard');
        }

        return response()->json(['deleted' => $deleted], $deleted ? 200 : 404);
    }

    public function render(Request $request, string $id): JsonResponse
    {
        $t = Template::query()->findOrFail($id);
        $vars = (array) $request->input('variables', []);
        try {
            $rendered = $this->renderer->render($t, $vars);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['template_id' => $id, 'rendered' => $rendered, 'format' => $t->format]);
    }
}
