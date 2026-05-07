<?php

declare(strict_types=1);

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Export\Jobs\RenderExportJob;
use App\Modules\Export\Services\ExportService;
use App\Modules\Reports\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ReportController extends Controller
{
    public function __construct(
        private readonly ExportService $exporter,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => Report::query()->count()]);
    }

    public function index(): JsonResponse
    {
        return response()->json(Report::query()->orderByDesc('updated_at')->limit(500)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Report::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string',
            'sections' => 'nullable|array',
            'metadata' => 'nullable|array',
            'template_id' => 'nullable|uuid',
            'project_id' => 'nullable|uuid',
            'status' => 'nullable|in:draft,review,published',
            'owner' => 'nullable|string',
        ]);

        return response()->json(Report::create($data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $r = Report::query()->findOrFail($id);
        $r->fill($request->only(['title', 'summary', 'sections', 'metadata', 'status']))->save();

        return response()->json($r);
    }

    public function publish(Request $request, string $id): JsonResponse
    {
        $r = Report::query()->findOrFail($id);
        $kind = (string) $request->input('kind', 'pdf');
        $job = $this->exporter->create(
            $kind,
            $r->template_id,
            'report',
            (string) $r->id,
            ['title' => $r->title, 'summary' => $r->summary, 'sections' => $r->sections, 'content' => $this->renderHtml($r)],
            $r->project_id,
            (string) ($request->user()?->getAuthIdentifier() ?? 'anonymous'),
        );
        RenderExportJob::dispatch($job->id);
        $r->export_id = $job->id;
        $r->status = 'published';
        $r->save();

        return response()->json(['report' => $r, 'export' => $job], 202);
    }

    private function renderHtml(Report $r): string
    {
        $html = '<h1>'.e((string) $r->title).'</h1>';
        if ($r->summary) {
            $html .= '<p>'.nl2br(e((string) $r->summary)).'</p>';
        }
        foreach ((array) ($r->sections ?? []) as $section) {
            $html .= '<h2>'.e((string) ($section['title'] ?? 'Section')).'</h2>';
            $html .= '<div>'.nl2br(e((string) ($section['body'] ?? ''))).'</div>';
        }

        return $html;
    }
}
