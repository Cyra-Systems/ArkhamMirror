<?php

declare(strict_types=1);

namespace App\Modules\Documents\Http\Controllers;

use App\Modules\Documents\Models\Document;
use App\Modules\Documents\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Document::query();
        if ($projectId = $request->string('project_id')->toString()) {
            $q->where('project_id', $projectId);
        }
        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }
        $limit = max(1, min(500, (int) $request->input('limit', 100)));

        return response()->json($q->orderByDesc('updated_at')->limit($limit)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Document::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Document::query()->findOrFail($id));
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:65536', // 64 MB
            'project_id' => 'nullable|uuid',
        ]);
        $doc = $this->service->ingest(
            $request->file('file'),
            $request->input('project_id'),
            (string) ($request->user()?->getAuthIdentifier() ?? 'anonymous'),
        );

        return response()->json($doc, 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $ok = $this->service->delete($id);

        return response()->json(['deleted' => $ok], $ok ? 200 : 404);
    }
}
