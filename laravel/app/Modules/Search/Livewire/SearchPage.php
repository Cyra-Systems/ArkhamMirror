<?php

declare(strict_types=1);

namespace App\Modules\Search\Livewire;

use App\Modules\Search\Services\SearchService;
use Livewire\Component;

class SearchPage extends Component
{
    public string $q = '';

    public string $mode = 'semantic'; // semantic | fulltext | rag

    /** @var list<array<string,mixed>> */
    public array $results = [];

    public ?string $answer = null;

    /** @var list<array<string,mixed>> */
    public array $sources = [];

    public function go(SearchService $service): void
    {
        $q = trim($this->q);
        $this->results = [];
        $this->answer = null;
        $this->sources = [];
        if ($q === '') {
            return;
        }
        try {
            $this->results = match ($this->mode) {
                'fulltext' => $service->fullText($q, 20),
                'rag' => [],
                default => $service->semantic($q, 20),
            };
            if ($this->mode === 'rag') {
                $resp = $service->rag($q, 5);
                $this->answer = $resp['answer'];
                $this->sources = $resp['sources'];
            }
        } catch (\Throwable $e) {
            $this->results = [];
            $this->answer = 'Search failed: '.$e->getMessage();
        }
    }

    public function render()
    {
        return view('search::page')->layout('layouts.app', ['title' => 'Search']);
    }
}
