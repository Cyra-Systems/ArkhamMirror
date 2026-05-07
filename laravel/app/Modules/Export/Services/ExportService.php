<?php

declare(strict_types=1);

namespace App\Modules\Export\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Services\StorageService;
use App\Modules\Export\Models\ExportJob;
use App\Modules\Templates\Models\Template;
use App\Modules\Templates\Services\TemplateRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/**
 * Renders an ExportJob using a template (optional) and writes the
 * resulting artifact to the local disk under shards/export/.
 */
final class ExportService
{
    public function __construct(
        private readonly EventBus $events,
        private readonly StorageService $storage,
        private readonly TemplateRenderer $renderer,
    ) {}

    /** @param array<string,mixed> $parameters */
    public function create(string $kind, ?string $templateId, ?string $subjectType, ?string $subjectId, array $parameters = [], ?string $projectId = null, ?string $owner = null): ExportJob
    {
        return ExportJob::create([
            'kind' => $kind,
            'template_id' => $templateId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'parameters' => $parameters,
            'project_id' => $projectId,
            'owner' => $owner,
        ]);
    }

    public function render(ExportJob $job): ExportJob
    {
        try {
            $job->status = 'rendering';
            $job->save();

            $vars = (array) ($job->parameters ?? []);
            $template = $job->template_id ? Template::query()->find($job->template_id) : null;
            $body = $template ? $this->renderer->render($template, $vars) : (string) ($vars['content'] ?? '');

            $relative = $this->storage->shardPath('export', $job->id.'.'.$this->extensionFor($job->kind));

            $bytes = match ($job->kind) {
                'pdf' => $this->renderPdf($body),
                'docx' => $this->renderDocx($body),
                'html', 'md', 'markdown' => $body,
                'json' => json_encode($vars, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}',
                default => $body,
            };
            $this->storage->disk()->put($relative, $bytes);

            $job->storage_path = $relative;
            $job->size_bytes = strlen($bytes);
            $job->status = 'completed';
            $job->completed_at = now();
            $job->save();

            $this->events->emit('export.completed', [
                'export_id' => $job->id,
                'kind' => $job->kind,
                'size_bytes' => $job->size_bytes,
            ], 'export-shard');
        } catch (\Throwable $e) {
            $job->status = 'failed';
            $job->error = $e->getMessage();
            $job->save();
            $this->events->emit('export.failed', [
                'export_id' => $job->id,
                'error' => $e->getMessage(),
            ], 'export-shard');
        }

        return $job;
    }

    private function renderPdf(string $html): string
    {
        return Pdf::loadHTML('<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12pt;line-height:1.4;}</style></head><body>'.$html.'</body></html>')->output();
    }

    private function renderDocx(string $html): string
    {
        $word = new PhpWord;
        $section = $word->addSection();
        // Strip HTML naively for DOCX paragraph rendering (good enough for templated text)
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));
        foreach (preg_split('/\n+/u', $text) ?: [$text] as $line) {
            $section->addText($line);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'docx-');
        IOFactory::createWriter($word, 'Word2007')->save($tmp);
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private function extensionFor(string $kind): string
    {
        return match ($kind) {
            'pdf' => 'pdf',
            'docx' => 'docx',
            'html' => 'html',
            'json' => 'json',
            'csv' => 'csv',
            'md', 'markdown' => 'md',
            default => 'bin',
        };
    }
}
