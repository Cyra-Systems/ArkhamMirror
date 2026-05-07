<?php

declare(strict_types=1);

namespace App\Modules\Ach\Livewire;

use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Services\MatrixService;
use Livewire\Attributes\Validate;
use Livewire\Component;

class MatrixListPage extends Component
{
    #[Validate('required|string|max:255')]
    public string $newName = '';

    #[Validate('required|string')]
    public string $newQuestion = '';

    public function create(MatrixService $service): void
    {
        $this->validate();
        $service->createMatrix(['name' => $this->newName, 'question' => $this->newQuestion]);
        $this->newName = '';
        $this->newQuestion = '';
        $this->dispatch('matrix-created');
    }

    public function delete(string $id, MatrixService $service): void
    {
        $service->deleteMatrix($id);
    }

    public function render()
    {
        return view('ach::matrix-list', [
            'matrices' => Matrix::query()->orderByDesc('updated_at')->limit(200)->get(),
        ])->layout('layouts.app', ['title' => 'ACH']);
    }
}
