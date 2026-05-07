<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Livewire;

use App\Modules\Dashboard\Services\DashboardService;
use Livewire\Component;

class DashboardPage extends Component
{
    public string $tab = 'health';

    public function mount(?string $tab = null): void
    {
        $this->tab = $tab ?: 'health';
    }

    public function render()
    {
        $svc = app(DashboardService::class);

        return view('dashboard::dashboard', [
            'tab' => $this->tab,
            'health' => $svc->health(),
            'database' => $svc->databaseStats(),
            'workers' => $svc->workerPools(),
            'events' => $svc->recentEvents(50),
            'llm' => $svc->llmStatus(),
        ])->layout('layouts.app', ['title' => 'Dashboard — '.ucfirst($this->tab)]);
    }
}
