<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Services\StorageService;
use App\Modules\Documents\Models\Document;
use Illuminate\Http\UploadedFile;

final class DocumentService
{
    public function __construct(
        private readonly EventBus $events,
        private readonly StorageService $storage,
    ) {}

    public function ingest(UploadedFile $file, ?string $projectId = null, ?string $uploadedBy = null): Document
    {
        $hash = hash_file('sha256', $file->getRealPath());

        // Dedup within project scope
        $existing = Document::query()
            ->where('hash_sha256', $hash)
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->first();
        if ($existing) {
            return $existing;
        }

        $relative = $this->storage->shardPath('documents', $hash.'.'.$file->getClientOriginalExtension());
        $this->storage->disk()->put($relative, file_get_contents($file->getRealPath()));

        $doc = Document::create([
            'title' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
            'size_bytes' => $file->getSize(),
            'hash_sha256' => $hash,
            'storage_path' => $relative,
            'source' => 'upload',
            'project_id' => $projectId,
            'uploaded_by' => $uploadedBy,
            'status' => 'uploaded',
        ]);

        $this->events->emit('documents.uploaded', [
            'document_id' => $doc->id,
            'project_id' => $projectId,
            'size_bytes' => $doc->size_bytes,
        ], 'documents-shard');

        return $doc;
    }

    public function delete(string $id): bool
    {
        $doc = Document::query()->find($id);
        if (! $doc) {
            return false;
        }
        if ($doc->storage_path) {
            try {
                $this->storage->disk()->delete($doc->storage_path);
            } catch (\Throwable) {
                // best-effort
            }
        }
        $deleted = (bool) $doc->delete();
        if ($deleted) {
            $this->events->emit('documents.deleted', ['document_id' => $id], 'documents-shard');
        }

        return $deleted;
    }
}
