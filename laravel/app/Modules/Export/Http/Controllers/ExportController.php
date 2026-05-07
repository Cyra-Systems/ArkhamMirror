<?php

declare(strict_types=1);

namespace App\Modules\Export\Http\Controllers;

use App\Modules\Export\Jobs\RenderExportJob;
use App\Modules\Export\Models\ExportJob;
use App\Modules\Export\Services\ExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

final class ExportController extends Controller
{
    public function __construct(
        private readonly ExportService $service,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => ExportJob::query()->where('status', 'queued')->count()]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = ExportJob::query();
        foreach (['kind', 'status', 'subject_type', 'subject_id', 'project_id'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }

        return response()->json($q->orderByDesc('updated_at')->limit(500)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(ExportJob::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => 'required|in:pdf,docx,html,json,csv,md,markdown',
            'template_id' => 'nullable|uuid',
            'subject_type' => 'nullable|string|max:32',
            'subject_id' => 'nullable|string|max:36',
            'parameters' => 'nullable|array',
            'project_id' => 'nullable|uuid',
            'sync' => 'nullable|boolean',
        ]);
        $job = $this->service->create(
            $data['kind'],
            $data['template_id'] ?? null,
            $data['subject_type'] ?? null,
            $data['subject_id'] ?? null,
            (array) ($data['parameters'] ?? []),
            $data['project_id'] ?? null,
            (string) ($request->user()?->getAuthIdentifier() ?? 'anonymous'),
        );
        if (($data['sync'] ?? false) === true) {
            $job = $this->service->render($job);
        } else {
            RenderExportJob::dispatch($job->id);
        }

        return response()->json($job, 201);
    }

    public function download(string $id)
    {
        $job = ExportJob::query()->findOrFail($id);
        if ($job->status !== 'completed' || ! $job->storage_path) {
            return response()->json(['error' => 'export not ready', 'status' => $job->status], 409);
        }
        if (! Storage::exists($job->storage_path)) {
            return response()->json(['error' => 'file missing'], 410);
        }

        return response()->stream(function () use ($job) {
            echo Storage::get($job->storage_path);
        }, 200, [
            'Content-Type' => $this->mimeFor($job->kind),
            'Content-Disposition' => 'attachment; filename="export-'.$job->id.'.'.$this->extFor($job->kind).'"',
        ]);
    }

    private function mimeFor(string $kind): string
    {
        return match ($kind) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'html' => 'text/html',
            'json' => 'application/json',
            'csv' => 'text/csv',
            default => 'text/plain',
        };
    }

    private function extFor(string $kind): string
    {
        return match ($kind) {
            'pdf' => 'pdf', 'docx' => 'docx', 'html' => 'html',
            'json' => 'json', 'csv' => 'csv', 'markdown' => 'md', 'md' => 'md',
            default => 'txt',
        };
    }
}
