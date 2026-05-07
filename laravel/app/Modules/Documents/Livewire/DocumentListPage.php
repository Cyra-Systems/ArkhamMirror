<?php

declare(strict_types=1);

namespace App\Modules\Documents\Livewire;

use App\Modules\Documents\Models\Document;
use App\Modules\Documents\Services\DocumentService;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class DocumentListPage extends Component
{
    use WithFileUploads;

    #[Validate('required|file|max:65536')]
    public $upload;

    public function save(DocumentService $service): void
    {
        $this->validate();
        if (! $this->upload) {
            return;
        }
        $service->ingest($this->upload, null, (string) (auth()->id() ?? 'web'));
        $this->upload = null;
        $this->dispatch('document-uploaded');
    }

    public function delete(string $id, DocumentService $service): void
    {
        $service->delete($id);
    }

    public function render()
    {
        return view('documents::list', [
            'documents' => Document::query()->orderByDesc('updated_at')->limit(200)->get(),
        ])->layout('layouts.app', ['title' => 'Documents']);
    }
}
