<?php

declare(strict_types=1);

namespace App\Modules\Letters\Http\Controllers;

use App\Modules\Export\Jobs\RenderExportJob;
use App\Modules\Export\Services\ExportService;
use App\Modules\Letters\Models\Letter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class LetterController extends Controller
{
    public function __construct(
        private readonly ExportService $exporter,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => Letter::query()->count()]);
    }

    public function index(): JsonResponse
    {
        return response()->json(Letter::query()->orderByDesc('updated_at')->limit(500)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Letter::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'recipient' => 'required|string|max:255',
            'body' => 'required|string',
            'template_id' => 'nullable|uuid',
            'project_id' => 'nullable|uuid',
            'sender' => 'nullable|string',
        ]);

        return response()->json(Letter::create($data), 201);
    }

    public function render(string $id): JsonResponse
    {
        $letter = Letter::query()->findOrFail($id);
        $job = $this->exporter->create(
            'pdf',
            $letter->template_id,
            'letter',
            (string) $letter->id,
            [
                'subject' => $letter->subject,
                'recipient' => $letter->recipient,
                'sender' => $letter->sender,
                'content' => '<h2>'.e($letter->subject).'</h2><p>To: '.e($letter->recipient).'</p>'.nl2br(e($letter->body)),
            ],
            $letter->project_id,
        );
        RenderExportJob::dispatch($job->id);
        $letter->export_id = $job->id;
        $letter->save();

        return response()->json(['letter' => $letter, 'export' => $job], 202);
    }
}
