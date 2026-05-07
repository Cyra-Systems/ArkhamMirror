<?php

declare(strict_types=1);

namespace App\Modules\Export\Jobs;

use App\Modules\Export\Models\ExportJob;
use App\Modules\Export\Services\ExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class RenderExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly string $exportId,
    ) {
        $this->onQueue('export');
    }

    public function handle(ExportService $service): void
    {
        $job = ExportJob::query()->find($this->exportId);
        if (! $job) {
            return;
        }
        $service->render($job);
    }
}
